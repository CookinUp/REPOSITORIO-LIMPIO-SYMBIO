import { useState, useEffect } from 'react'
import { useForm } from 'react-hook-form'
import { Lock, Save, User, Building2, Camera, CreditCard, Download, Trash2, X, AlertTriangle, Rocket, CheckCircle2 } from 'lucide-react'
import toast from 'react-hot-toast'
import api from '../../utils/api'
import useAuthStore from '../../hooks/useAuthStore'
import MarketPreferences from '../market/MarketPreferences'

export default function ProfilePage() {
  const { user, updateUser, clearDeletedAccount } = useAuthStore()
  const [loading, setLoading] = useState(false)
  const [savingProfile, setSavingProfile] = useState(false)
  const [avatarFile, setAvatarFile] = useState(null)
  const [avatarPreview, setAvatarPreview] = useState(null)
  const [deleteStep, setDeleteStep] = useState(0)
  const [deleteLoading, setDeleteLoading] = useState(false)
  const [exportLoading, setExportLoading] = useState(false)
  const [preflight, setPreflight] = useState(null)
  const [deleteForm, setDeleteForm] = useState({ confirmation: '', currentPassword: '', reason: '', comment: '' })
  const [profileRestaurants, setProfileRestaurants] = useState(null)
  const [restaurantError, setRestaurantError] = useState(false)
  const [restaurantRetry, setRestaurantRetry] = useState(0)
  const [licenseInfo, setLicenseInfo] = useState(null)
  const [demoDaysLeft, setDemoDaysLeft] = useState(null)
  const [plans, setPlans] = useState([])
  const [activationOpen, setActivationOpen] = useState(false)
  const [selectedPlanId, setSelectedPlanId] = useState('')
  const [billingCycle, setBillingCycle] = useState('monthly')
  const [activationLoading, setActivationLoading] = useState(false)

  const { register: regPwd, handleSubmit: handlePwd, reset: resetPwd, formState: { errors: errPwd } } = useForm()
  const { register: regProfile, handleSubmit: handleProfile, reset: resetProfile, watch: watchProfile } = useForm()
  const watchedPaymentMethod = watchProfile('paymentMethod', 'transferencia')

  useEffect(() => {
    api.get('/users/profile').then(r => {
      resetProfile({
        firstName: r.data.user?.first_name || user?.firstName || '',
        lastName: r.data.user?.last_name || user?.lastName || '',
        phone: r.data.user?.phone || '',
        nombreComercial: r.data.client?.nombre_comercial || '',
        companyName: r.data.client?.company_name || '',
        companyNif: r.data.client?.tax_id || '',
        companyEmail: r.data.client?.email || '',
        companyPhone: r.data.client?.phone || '',
        companyAddress: r.data.client?.address || '',
        companyCity: r.data.client?.city || '',
        companyProvince: r.data.client?.province || '',
        companyPostal: r.data.client?.postal_code || '',
        companyCountry: r.data.client?.country || 'España',
        companyWeb: r.data.client?.website || '',
        companyNotes: r.data.client?.notes || '',
        paymentMethod: r.data.client?.payment_method || 'transferencia',
        iban: r.data.client?.iban || '',
        banco: r.data.client?.banco || '',
        titularCuenta: r.data.client?.titular_cuenta || '',
        notasPago: r.data.client?.notas_pago || '',
      })
    }).catch(() => {
      resetProfile({
        firstName: user?.firstName || user?.first_name || '',
        lastName: user?.lastName || user?.last_name || '',
      })
    })
  }, [])

  useEffect(() => {
    if (user?.role !== 'admin') return
    const controller = new AbortController()
    setRestaurantError(false)
    api.get('/users/profile', { params: { section: 'restaurants' }, signal: controller.signal }).then(({data}) => {
      if (!controller.signal.aborted) setProfileRestaurants(data.restaurants ?? [])
    }).catch(() => { if (!controller.signal.aborted) setRestaurantError(true) })
    return () => controller.abort()
  }, [user?.id, user?.role, restaurantRetry])

  useEffect(() => {
    api.get('/licenses/my-license').then(r => {
      setLicenseInfo(r.data.license || null)
      setDemoDaysLeft(r.data.daysLeft ?? null)
    }).catch(() => {})
  }, [])

  const openActivation = async () => {
    try {
      const response = await api.get('/licenses/plans')
      const availablePlans = (response.data.plans || []).filter(plan => plan.code !== 'demo')
      setPlans(availablePlans)
      setSelectedPlanId(availablePlans[0]?.id ? String(availablePlans[0].id) : '')
      setBillingCycle('monthly')
      setActivationOpen(true)
    } catch (error) {
      toast.error(error.response?.data?.error || 'No se pudieron cargar los planes')
    }
  }

  const requestActivation = async () => {
    if (!selectedPlanId) { toast.error('Selecciona un plan'); return }
    setActivationLoading(true)
    try {
      await api.post('/licenses/request-activation', { planId: Number(selectedPlanId), billingCycle })
      toast.success('Solicitud de activación enviada a administración')
      setActivationOpen(false)
    } catch (error) {
      toast.error(error.response?.data?.error || 'No se pudo enviar la solicitud')
    } finally { setActivationLoading(false) }
  }

  const handleAvatarChange = (e) => {
    const file = e.target.files[0]
    if (!file) return
    setAvatarFile(file)
    setAvatarPreview(URL.createObjectURL(file))
  }

  const onSaveProfile = async (data) => {
    setSavingProfile(true)
    try {
      if (avatarFile) {
        const fd = new FormData(); fd.append('avatar', avatarFile)
        const r = await api.post('/users/upload-avatar', fd, { headers: { 'Content-Type': 'multipart/form-data' } })
        if (r.data.avatarUrl) updateUser({ avatarUrl: r.data.avatarUrl })
      }
      await api.put('/users/update-profile', data)
      toast.success('Perfil actualizado correctamente')
      updateUser({ firstName: data.firstName, first_name: data.firstName, lastName: data.lastName, last_name: data.lastName })
    } catch (err) { toast.error(err.response?.data?.error || 'Error al guardar') }
    finally { setSavingProfile(false) }
  }

  const onChangePwd = async (data) => {
    if (data.newPassword !== data.confirmPassword) { toast.error('Las contraseñas no coinciden'); return }
    setLoading(true)
    try {
      await api.put('/users/change-password', { currentPassword: data.currentPassword, newPassword: data.newPassword })
      toast.success('Contraseña actualizada. Inicia sesión de nuevo.')
      resetPwd()
    } catch (err) { toast.error(err.response?.data?.error || 'Error') }
    finally { setLoading(false) }
  }

  const downloadMyData = async () => {
    setExportLoading(true)
    try {
      const response = await api.post('/account/export', {}, { responseType: 'blob' })
      const url = URL.createObjectURL(response.data)
      const link = document.createElement('a'); link.href = url; link.download = `symbio_export_${new Date().toISOString().slice(0,10)}.zip`; link.click()
      URL.revokeObjectURL(url)
      toast.success('Exportación descargada')
    } catch (error) { toast.error(error.response?.data?.error || 'No se pudo generar la exportación') }
    finally { setExportLoading(false) }
  }

  const startDeletion = async () => {
    try {
      const response = await api.get('/account/preflight')
      setPreflight(response.data)
      setDeleteStep(1)
    } catch (error) { toast.error(error.response?.data?.error || 'No se pudo revisar la cuenta') }
  }

  const deleteAccount = async () => {
    if (preflight?.blockedByLegalRetention) {
      const labels = { symbio_contratos: 'contratos', symbio_contrato_copias: 'copias firmadas', symbio_facturas: 'facturas', symbio_presupuestos: 'presupuestos', consultoria_facturas: 'facturas de consultoría' }
      const details = Object.entries(preflight.legalRetention || {}).filter(([, count]) => Number(count) > 0).map(([key, count]) => `${count} ${labels[key] || key}`).join(', ')
      toast.error(`No se puede eliminar todavía: existen documentos sujetos a conservación legal${details ? ` (${details})` : ''}.`)
      return
    }
    if (deleteForm.confirmation !== 'ELIMINAR' || !deleteForm.reason || !deleteForm.currentPassword) { toast.error('Completa la confirmación, contraseña y motivo de baja'); return }
    setDeleteLoading(true)
    try {
      await api.delete('/account/delete', { data: deleteForm })
      clearDeletedAccount()
      if ('caches' in window) { const keys = await caches.keys(); await Promise.all(keys.map(key => caches.delete(key))) }
      if ('serviceWorker' in navigator) { const regs = await navigator.serviceWorker.getRegistrations(); await Promise.all(regs.map(reg => reg.unregister())) }
      window.location.replace('/cuenta-eliminada')
    } catch (error) { toast.error(error.response?.data?.error || 'No se pudo eliminar la cuenta') }
    finally { setDeleteLoading(false) }
  }

  const avatarUrl = avatarPreview || user?.avatarUrl || null
  const initials = ((user?.firstName || user?.first_name || 'U')[0] + (user?.lastName || user?.last_name || '')[0]).toUpperCase()
  const isDemo = licenseInfo?.status === 'demo'
  const formatPrice = value => value === null || value === undefined || value === '' ? 'Consultar' : `${Number(value).toLocaleString('es-ES', { minimumFractionDigits: 2, maximumFractionDigits: 2 })} €`

  return (
    <div className="space-y-6 animate-fade-in w-full max-w-[1600px] mx-auto">
      <h1 className="text-2xl font-bold text-symbio-black">Mi Perfil</h1>

      {user?.role === 'admin' && <MarketPreferences />}

      {/* Datos personales + empresa */}
      <div className="card">
        <h3 className="font-bold text-lg mb-5 flex items-center gap-2"><User size={18} className="text-symbio-red" />Datos personales</h3>
        <form onSubmit={handleProfile(onSaveProfile)} className="space-y-5">

          {/* Avatar */}
          <div className="flex items-center gap-5">
            <div className="relative flex-shrink-0">
              {avatarUrl
                ? <img src={avatarUrl} alt="Avatar" className="w-20 h-20 rounded-full object-cover border-2 border-symbio-beige" />
                : <div className="w-20 h-20 rounded-full bg-symbio-red flex items-center justify-center text-white text-2xl font-bold">{initials}</div>
              }
              <label className="absolute -bottom-1 -right-1 w-7 h-7 bg-symbio-black rounded-full flex items-center justify-center cursor-pointer hover:bg-symbio-red transition-colors">
                <Camera size={14} className="text-white" />
                <input type="file" accept="image/*" className="hidden" onChange={handleAvatarChange} />
              </label>
            </div>
            <div>
              <p className="font-semibold text-symbio-black">{user?.firstName || user?.first_name} {user?.lastName || user?.last_name}</p>
              <p className="text-gray-500 text-sm">{user?.email}</p>
              <span className="badge-blue capitalize text-xs mt-1">{user?.role}</span>
            </div>
          </div>

          {/* Datos personales */}
          <div className="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
            <div><label className="label">Nombre</label><input {...regProfile('firstName')} className="input-field" /></div>
            <div><label className="label">Apellido</label><input {...regProfile('lastName')} className="input-field" /></div>
            <div><label className="label">Teléfono personal</label><input {...regProfile('phone')} type="tel" placeholder="+34 600 000 000" className="input-field" /></div>
          </div>

          {/* Datos empresa */}
          <div className="border-t pt-5 mt-2">
            <h4 className="font-semibold text-gray-700 mb-4 flex items-center gap-2"><Building2 size={16} className="text-symbio-red" />Datos de empresa</h4>
            <div className="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
              <div className="md:col-span-2 xl:col-span-3">
                <label className="label">Nombre comercial <span className="text-xs text-gray-400">(aparece en PDFs y documentos)</span></label>
                <input {...regProfile('nombreComercial')} className="input-field" placeholder="Nombre con el que aparece en documentos..." />
              </div>
              <div className="md:col-span-2 xl:col-span-3">
                <label className="label">Razón social</label>
                <input {...regProfile('companyName')} className="input-field" />
              </div>
              <div>
                <label className="label">NIF / CIF</label>
                <input {...regProfile('companyNif')} className="input-field" placeholder="B12345678" />
              </div>
              <div>
                <label className="label">Email empresa</label>
                <input {...regProfile('companyEmail')} type="email" className="input-field" placeholder="empresa@ejemplo.com" />
              </div>
              <div>
                <label className="label">Teléfono empresa</label>
                <input {...regProfile('companyPhone')} type="tel" className="input-field" />
              </div>
              <div>
                <label className="label">Web</label>
                <input {...regProfile('companyWeb')} type="url" placeholder="https://..." className="input-field" />
              </div>
              <div className="md:col-span-2 xl:col-span-3">
                <label className="label">Dirección</label>
                <input {...regProfile('companyAddress')} className="input-field" />
              </div>
              <div>
                <label className="label">Ciudad</label>
                <input {...regProfile('companyCity')} className="input-field" />
              </div>
              <div>
                <label className="label">Provincia</label>
                <input {...regProfile('companyProvince')} className="input-field" />
              </div>
              <div>
                <label className="label">Código postal</label>
                <input {...regProfile('companyPostal')} className="input-field" placeholder="46001" />
              </div>
              <div>
                <label className="label">País</label>
                <input {...regProfile('companyCountry')} className="input-field" />
              </div>
              <div className="md:col-span-2 xl:col-span-3">
                <label className="label">Notas</label>
                <textarea {...regProfile('companyNotes')} rows={2} className="input-field resize-none" />
              </div>
            </div>
          </div>

          {/* Métodos de pago */}
          <div className="border border-gray-200 rounded-xl p-4">
            <h4 className="font-semibold text-sm mb-3 flex items-center gap-2"><CreditCard size={14} className="text-symbio-red" />Método de pago preferido</h4>
            <div className="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
              <div>
                <label className="label">Método de pago</label>
                <select {...regProfile('paymentMethod')} className="input-field">
                  <option value="transferencia">Transferencia bancaria</option>
                  <option value="domiciliacion">Domiciliación bancaria (SEPA)</option>
                  <option value="tarjeta">Tarjeta de crédito/débito</option>
                  <option value="paypal">PayPal</option>
                  <option value="otro">Otro</option>
                </select>
              </div>
              {['transferencia', 'domiciliacion'].includes(watchedPaymentMethod) && (<>
                <div><label className="label">Banco</label><input {...regProfile('banco')} placeholder="Nombre del banco..." className="input-field" /></div>
                <div><label className="label">IBAN</label><input {...regProfile('iban')} placeholder="ES00 0000 0000 0000 0000 0000" className="input-field font-mono" /></div>
                <div><label className="label">Titular de la cuenta</label><input {...regProfile('titularCuenta')} placeholder="Nombre del titular..." className="input-field" /></div>
              </>)}
              {watchedPaymentMethod === 'paypal' && (
                <div className="md:col-span-2 xl:col-span-3"><label className="label">Email de PayPal</label><input {...regProfile('iban')} placeholder="email@paypal.com" className="input-field" /></div>
              )}
              {watchedPaymentMethod === 'tarjeta' && (
                <div className="md:col-span-2 xl:col-span-3 bg-blue-50 rounded-xl p-3 text-sm text-blue-700">
                  <p className="font-semibold">💳 Pago con tarjeta</p>
                  <p className="text-xs mt-1">El cobro se realizará a la tarjeta registrada. Contacta con admin@cookinup.es para actualizar los datos de tarjeta.</p>
                </div>
              )}
              <div className="md:col-span-2 xl:col-span-3"><label className="label">Notas de pago</label><textarea {...regProfile('notasPago')} rows={2} className="input-field resize-none" placeholder="Instrucciones especiales de pago..." /></div>
            </div>
          </div>

          <button type="submit" disabled={savingProfile} className="btn-primary">
            {savingProfile ? <div className="spinner w-5 h-5" /> : <><Save size={16} />Guardar perfil</>}
          </button>
        </form>
      </div>

      {isDemo && user?.role === 'admin' && <div className="card border-2 border-amber-200 bg-amber-50/40">
        <div className="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
          <div className="flex items-start gap-3">
            <div className="w-11 h-11 rounded-xl bg-amber-100 flex items-center justify-center flex-shrink-0"><Rocket size={21} className="text-amber-700" /></div>
            <div>
              <h3 className="font-bold text-lg text-symbio-black">Activa tu cuenta SYMBIO</h3>
              <p className="text-sm text-gray-600 mt-1">{demoDaysLeft > 0 ? `Te quedan ${demoDaysLeft} día${demoDaysLeft === 1 ? '' : 's'} de demo gratuita.` : 'Tu periodo de demo ha finalizado.'} Selecciona el plan que mejor se adapte a tu negocio.</p>
            </div>
          </div>
          <button type="button" onClick={openActivation} className="btn-primary lg:flex-shrink-0"><Rocket size={16}/>Solicitar activación</button>
        </div>
      </div>}

      {user?.role === 'admin' && <section className="card space-y-3" aria-label="Restaurantes de tu organización">
        <h2 className="font-bold text-lg">Restaurantes de tu organización</h2>
        {restaurantError ? <p role="alert">No se pudieron cargar los restaurantes. <button type="button" className="underline" onClick={() => setRestaurantRetry(n => n + 1)}>Reintentar</button></p> : !profileRestaurants ? <p role="status">Cargando restaurantes…</p> : profileRestaurants.length === 0 ? <p>No hay restaurantes guardados.</p> : profileRestaurants.map(r => <article key={r.id} className="rounded-xl bg-symbio-beige p-4 space-y-2">
          <h3 className="font-semibold">{r.name}</h3>
          <dl className="grid sm:grid-cols-2 gap-2 text-sm">{[['Dirección',r.address],['Ciudad',r.city],['Teléfono',r.phone],['Email de contacto',r.email]].map(([label,value]) => <div key={label}><dt className="text-gray-500">{label}</dt><dd className="break-words">{value || 'No indicado'}</dd></div>)}</dl>
        </article>)}
      </section>}

      {/* Cambiar contraseña */}
      <div className="card">
        <h3 className="font-bold text-lg mb-4 flex items-center gap-2"><Lock size={18} className="text-symbio-red" />Cambiar contraseña</h3>
        <form onSubmit={handlePwd(onChangePwd)} className="space-y-4">
          <div className="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div><label className="label">Contraseña actual</label><input {...regPwd('currentPassword', { required: 'Requerida' })} type="password" autoComplete="current-password" className={`input-field ${errPwd.currentPassword ? 'input-error' : ''}`} /></div>
            <div><label className="label">Nueva contraseña</label><input {...regPwd('newPassword', { required: 'Requerida', minLength: { value: 8, message: 'Mínimo 8 caracteres' }, pattern: { value: /^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)/, message: 'Mayúsculas, minúsculas y números' } })} type="password" autoComplete="new-password" className={`input-field ${errPwd.newPassword ? 'input-error' : ''}`} />{errPwd.newPassword && <p className="error-msg">{errPwd.newPassword.message}</p>}</div>
            <div><label className="label">Confirmar contraseña</label><input {...regPwd('confirmPassword', { required: 'Requerida' })} type="password" autoComplete="new-password" className="input-field" /></div>
          </div>
          <button type="submit" disabled={loading} className="btn-primary">{loading ? <div className="spinner w-5 h-5" /> : <><Save size={16} />Guardar contraseña</>}</button>
        </form>
      </div>

      {user?.role === 'admin' && <div className="card border-2 border-red-200 bg-red-50/30">
        <h3 className="font-bold text-lg mb-2 flex items-center gap-2 text-red-700"><AlertTriangle size={18} />Eliminar cuenta</h3>
        <p className="text-sm text-gray-600 mb-4">Antes de eliminar tu cuenta puedes descargar una copia de tus datos.</p>
        <div className="flex flex-wrap gap-3">
          <button type="button" onClick={downloadMyData} disabled={exportLoading} className="btn-secondary"><Download size={16}/>{exportLoading ? 'Generando...' : 'Descargar mis datos'}</button>
          <button type="button" onClick={startDeletion} className="btn-danger"><Trash2 size={16}/>Eliminar mi cuenta</button>
        </div>
        {preflight?.blockedByLegalRetention && <p className="text-xs text-amber-700 mt-3">La eliminación automática se bloqueará mientras existan documentos sujetos a revisión de conservación legal.</p>}
      </div>}

      {activationOpen && <div className="fixed inset-0 z-[110] bg-black/60 flex items-center justify-center p-3 sm:p-5">
        <div className="bg-white rounded-2xl shadow-2xl w-full max-w-6xl max-h-[92vh] overflow-y-auto p-4 sm:p-6 lg:p-8">
          <div className="flex items-start justify-between gap-4 mb-5">
            <div><h2 className="text-xl sm:text-2xl font-bold text-symbio-black">Solicitar activación</h2><p className="text-sm text-gray-500 mt-1">Elige un plan y enviaremos la solicitud directamente a administración.</p></div>
            <button type="button" onClick={() => setActivationOpen(false)} className="p-2 rounded-lg hover:bg-gray-100"><X size={20}/></button>
          </div>
          <div className="inline-flex rounded-xl bg-symbio-beige p-1 mb-5">
            <button type="button" onClick={() => setBillingCycle('monthly')} className={`px-4 py-2 rounded-lg text-sm font-semibold ${billingCycle === 'monthly' ? 'bg-white shadow text-symbio-red' : 'text-gray-500'}`}>Mensual</button>
            <button type="button" onClick={() => setBillingCycle('yearly')} className={`px-4 py-2 rounded-lg text-sm font-semibold ${billingCycle === 'yearly' ? 'bg-white shadow text-symbio-red' : 'text-gray-500'}`}>Anual</button>
          </div>
          {plans.length > 0 ? <div className="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
            {plans.map(plan => {
              const selected = String(plan.id) === selectedPlanId
              const price = billingCycle === 'yearly' ? plan.price_yearly : plan.price_monthly
              const isEnterprise = plan.code === 'empresa_premium'
              return <button key={plan.id} type="button" onClick={() => setSelectedPlanId(String(plan.id))} className={`text-left rounded-2xl border-2 p-5 transition-all ${selected ? 'border-symbio-red bg-red-50 shadow-md' : 'border-gray-200 bg-white hover:border-red-200'}`}>
                <div className="flex items-start justify-between gap-3"><div><p className="text-lg font-bold text-symbio-black">{plan.name}</p><p className="text-xs text-gray-500 mt-1">{plan.description || 'Plan profesional SYMBIO'}</p></div>{selected && <CheckCircle2 size={21} className="text-symbio-red flex-shrink-0"/>}</div>
                <p className="text-2xl font-bold text-symbio-red mt-5">{formatPrice(price)}<span className="text-xs font-normal text-gray-500">/{isEnterprise ? 'restaurante/' : ''}{billingCycle === 'yearly' ? 'año' : 'mes'}</span></p>
                <p className="text-xs text-gray-500 mt-2">{isEnterprise ? 'Precio unitario por cada restaurante contratado. El importe final dependerá del número de restaurantes.' : 'Precio total del plan para un único restaurante.'}</p>
                <div className="mt-4 text-xs text-gray-600 space-y-1"><p>{isEnterprise ? (plan.max_restaurants === -1 ? 'Restaurantes ilimitados' : `Hasta ${plan.max_restaurants || 1} restaurantes`) : '1 restaurante'}</p><p>{plan.max_users === -1 ? 'Usuarios ilimitados' : `${plan.max_users || 1} usuarios`}</p><p>{plan.max_devices === -1 ? 'Dispositivos ilimitados' : `${plan.max_devices || 1} dispositivos por usuario`}</p></div>
              </button>
            })}
          </div> : <div className="rounded-xl bg-gray-50 p-6 text-center text-gray-500">No hay planes disponibles.</div>}
          <div className="flex flex-col-reverse sm:flex-row sm:justify-end gap-3 mt-6 pt-5 border-t"><button type="button" onClick={() => setActivationOpen(false)} className="btn-secondary">Cancelar</button><button type="button" onClick={requestActivation} disabled={!selectedPlanId || activationLoading} className="btn-primary">{activationLoading ? 'Enviando...' : 'Enviar solicitud'}</button></div>
        </div>
      </div>}

      {deleteStep > 0 && <div className="fixed inset-0 z-[100] bg-black/60 flex items-center justify-center p-4">
        <div className="bg-white rounded-2xl shadow-2xl w-full max-w-lg p-6">
          <div className="flex justify-between gap-3 mb-4"><h2 className="text-xl font-bold text-red-700">Eliminar cuenta</h2><button onClick={() => setDeleteStep(0)}><X size={20}/></button></div>
          {deleteStep === 1 && <>
            <h3 className="font-bold mb-3">¿Seguro que deseas eliminar tu cuenta?</h3>
            <p className="text-sm text-gray-600 mb-2">Esta acción eliminará permanentemente todos tus datos de Symbio.</p>
            <p className="text-sm font-semibold text-red-600 mb-6">No podrá deshacerse.</p>
            <div className="flex gap-3"><button className="btn-secondary flex-1" onClick={() => setDeleteStep(0)}>Cancelar</button><button className="btn-danger flex-1" onClick={() => setDeleteStep(2)}>Continuar</button></div>
          </>}
          {deleteStep === 2 && <>
            <label className="label">Para confirmar escribe: <strong>ELIMINAR</strong></label>
            <input value={deleteForm.confirmation} onChange={e => setDeleteForm(p => ({...p, confirmation:e.target.value}))} className="input-field mb-4" autoComplete="off" />
            <label className="label">Contraseña actual</label>
            <input type="password" value={deleteForm.currentPassword} onChange={e => setDeleteForm(p => ({...p, currentPassword:e.target.value}))} className="input-field mb-5" autoComplete="current-password" />
            <div className="flex gap-3"><button className="btn-secondary flex-1" onClick={() => setDeleteStep(1)}>Atrás</button><button disabled={deleteForm.confirmation !== 'ELIMINAR' || !deleteForm.currentPassword} className="btn-danger flex-1" onClick={() => setDeleteStep(3)}>Continuar</button></div>
          </>}
          {deleteStep === 3 && <>
            <label className="label">¿Por qué abandonas Symbio?</label>
            <select value={deleteForm.reason} onChange={e => setDeleteForm(p => ({...p, reason:e.target.value}))} className="input-field mb-4">
              <option value="">Selecciona un motivo</option><option value="no_uso">No lo utilizo</option><option value="demasiado_caro">Es demasiado caro</option><option value="faltan_funcionalidades">Me faltan funcionalidades</option><option value="otra_plataforma">Utilizo otra plataforma</option><option value="problemas_tecnicos">Problemas técnicos</option><option value="cierre_negocio">Cierre de negocio</option><option value="otro">Otro</option>
            </select>
            <label className="label">Comentarios opcionales</label>
            <textarea maxLength={500} value={deleteForm.comment} onChange={e => setDeleteForm(p => ({...p, comment:e.target.value}))} className="input-field mb-1" rows={4}/>
            <p className="text-xs text-gray-500 mb-5">No incluyas nombres, emails, teléfonos, direcciones ni datos fiscales.</p>
            {preflight?.blockedByLegalRetention && <div className="bg-amber-50 border border-amber-300 rounded-xl p-3 mb-4 text-sm text-amber-800"><p className="font-bold">Supresión automática bloqueada</p><p>Existen contratos, copias firmadas, facturas o presupuestos sujetos a revisión de conservación legal. Puedes pulsar el botón para ver el detalle exacto.</p></div>}
            <div className="flex gap-3"><button className="btn-secondary flex-1" onClick={() => setDeleteStep(2)}>Atrás</button><button disabled={!deleteForm.reason || deleteLoading} className="btn-danger flex-1" onClick={deleteAccount}>{deleteLoading ? 'Eliminando...' : 'Eliminar definitivamente'}</button></div>
          </>}
        </div>
      </div>}

      {/* Info licencia */}
      <div className="card bg-symbio-beige border-0 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <p className="text-sm text-gray-600">{isDemo ? 'Cuando estés listo, solicita la activación desde SYMBIO y administración recibirá tus datos y el plan elegido.' : 'Para cambiar de plan o revisar tu contratación contacta con administración.'}</p>
        {isDemo && user?.role === 'admin' && <button type="button" onClick={openActivation} className="btn-primary sm:flex-shrink-0"><Rocket size={16}/>Solicitar activación</button>}
      </div>
    </div>
  )
}