import { useEffect, useState } from 'react'
import { CreditCard, FileSignature, Download, CheckCircle, Clock, Building2, CalendarDays, MapPin, UserRound, BadgeCheck } from 'lucide-react'
import api from '../../utils/api'

const money = value => value === null || value === undefined || value === '' ? '—' : `${Number(value).toLocaleString('es-ES', { minimumFractionDigits: 2, maximumFractionDigits: 2 })} €`
const dateEs = value => value ? new Date(`${String(value).slice(0, 10)}T00:00:00`).toLocaleDateString('es-ES') : '—'

export default function LicensePage() {
  const [license, setLicense] = useState(null)
  const [daysLeft, setDaysLeft] = useState(null)
  const [contrato, setContrato] = useState(null)
  const [loading, setLoading] = useState(true)

  useEffect(() => {
    api.get('/licenses/my-license')
      .then(r => { setLicense(r.data.license); setDaysLeft(r.data.daysLeft); setContrato(r.data.contrato || null) })
      .catch(() => {})
      .finally(() => setLoading(false))
  }, [])

  if (loading) return <div className="flex justify-center py-20"><div className="spinner w-10 h-10" /></div>
  if (!license) return <div className="card text-center py-12 text-gray-500">No se encontró información de licencia.</div>

  const statusMap = { demo: { label: 'Demo', cls: 'badge-yellow' }, active: { label: 'Activa', cls: 'badge-green' }, grace_period: { label: 'Gracia', cls: 'badge-orange' }, suspended: { label: 'Suspendida', cls: 'badge-red' }, pending_verification: { label: 'Pendiente', cls: 'badge-gray' } }
  const st = statusMap[license.status] || { label: license.status, cls: 'badge-gray' }
  const modules = [['Productos', license.mod_products], ['Proveedores', license.mod_suppliers], ['Recetas', license.mod_recipes], ['Cartas', license.mod_menus_carta], ['Eventos', license.mod_events], ['Operativas', license.mod_operations], ['Inventario', license.mod_inventory], ['Clientes', license.mod_clients], ['Presupuestos', license.mod_budgets], ['APPCC', license.mod_appcc_registros], ['Consultoría', license.mod_consultoria]]
  const iva = Number(contrato?.iva_porcentaje || 0)
  const monthlyVat = contrato?.precio_mensual == null ? null : Number(contrato.precio_mensual) * (1 + iva / 100)
  const annualVat = contrato?.precio_anual == null ? null : Number(contrato.precio_anual) * (1 + iva / 100)
  const openPdf = () => {
    const token = localStorage.getItem('accessToken')
    window.open(`/api/superadmin/contrato-pdf/${contrato.id}?token=${encodeURIComponent(token || '')}`, '_blank', 'noopener,noreferrer')
  }

  return (
    <div className="space-y-6 animate-fade-in">
      <h1 className="text-2xl font-bold text-symbio-black">Mi Licencia</h1>
      <div className="card">
        <div className="flex items-start justify-between flex-wrap gap-4"><div><div className="flex items-center gap-3 mb-2"><CreditCard size={24} className="text-symbio-red" /><h2 className="text-xl font-bold">{license.plan_name}</h2><span className={st.cls}>{st.label}</span></div>{daysLeft !== null && <p className="text-gray-500 text-sm">{license.status === 'demo' ? (daysLeft > 0 ? `${daysLeft} día${daysLeft === 1 ? '' : 's'} restantes de demo` : 'Demo expirada') : (daysLeft > 0 ? `${daysLeft} días restantes` : 'Expirada')}</p>}</div></div>
        <div className="grid grid-cols-2 sm:grid-cols-3 gap-4 mt-6"><div className="bg-symbio-beige rounded-xl p-4"><p className="text-xs text-gray-500 mb-1">Usuarios</p><p className="text-2xl font-bold">{license.current_users || 0}<span className="text-sm text-gray-400">/{license.max_users === -1 || license.max_users === null ? '∞' : license.max_users}</span></p></div><div className="bg-symbio-beige rounded-xl p-4"><p className="text-xs text-gray-500 mb-1">Restaurantes</p><p className="text-2xl font-bold">{license.current_restaurants || 0}<span className="text-sm text-gray-400">/{license.max_restaurants === -1 || license.max_restaurants === null ? '∞' : license.max_restaurants}</span></p></div><div className="bg-symbio-beige rounded-xl p-4"><p className="text-xs text-gray-500 mb-1">Dispositivos/usuario</p><p className="text-2xl font-bold">{license.max_devices === -1 || license.max_devices === null ? '∞' : license.max_devices}</p></div></div>
        <div className="mt-6"><p className="text-sm font-semibold text-gray-700 mb-3">Módulos incluidos</p><div className="flex flex-wrap gap-2">{modules.map(([name, active]) => <span key={name} className={active ? 'badge-green' : 'badge-gray'}>{name}</span>)}</div></div>
      </div>

      {contrato && (
        <section className="bg-white rounded-2xl shadow-symbio overflow-hidden border border-gray-100">
          <div className="p-5 sm:p-6 border-b border-gray-100 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div className="flex items-center gap-3">
              <div className="w-11 h-11 rounded-xl bg-red-50 flex items-center justify-center"><FileSignature size={23} className="text-symbio-red" /></div>
              <div><h2 className="text-xl font-bold text-symbio-black">Mi Contrato</h2><p className="text-xs text-gray-400">Información contractual de tu licencia SYMBIO</p></div>
              <span className={`ml-1 inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-semibold ${contrato.firmado ? 'bg-green-100 text-green-700' : 'bg-amber-100 text-amber-700'}`}>
                {contrato.firmado ? <CheckCircle size={13} /> : <Clock size={13} />}{contrato.firmado ? 'Firmado' : 'Pendiente'}
              </span>
            </div>
            <button onClick={openPdf} className="inline-flex items-center justify-center gap-2 rounded-xl bg-symbio-beige px-4 py-2.5 text-sm font-semibold text-symbio-black hover:bg-[#eadfd4] transition-colors"><Download size={16} />Descargar PDF</button>
          </div>

          <div className="p-5 sm:p-6 space-y-4">
            <div className="grid grid-cols-1 sm:grid-cols-3 gap-3">
              <div className="rounded-xl bg-symbio-beige p-4"><p className="text-xs text-gray-500 mb-1">Número de contrato</p><p className="font-bold text-symbio-black">{contrato.numero || '—'}</p></div>
              <div className="rounded-xl bg-symbio-beige p-4"><p className="text-xs text-gray-500 mb-1">Plan</p><p className="font-bold text-symbio-black uppercase">{contrato.plan_nombre || '—'}</p></div>
              <div className="rounded-xl bg-symbio-beige p-4"><p className="text-xs text-gray-500 mb-1">Establecimientos</p><p className="font-bold text-symbio-black flex items-center gap-2"><Building2 size={15} className="text-symbio-red" />{contrato.max_restaurantes ?? 'Sin límite'}</p></div>
            </div>

            <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
              <div className="rounded-xl bg-red-50 p-4 border border-red-100"><p className="text-xs text-gray-500">Total mensual</p><p className="text-xl font-bold text-symbio-red mt-1">{money(monthlyVat)}<span className="text-xs font-normal text-gray-500">/mes</span></p><p className="text-xs text-gray-400 mt-1">Base {money(contrato.precio_mensual)} + {iva.toFixed(2)}% IVA</p></div>
              <div className="rounded-xl bg-red-50 p-4 border border-red-100"><p className="text-xs text-gray-500">Total anual</p><p className="text-xl font-bold text-symbio-red mt-1">{money(annualVat)}<span className="text-xs font-normal text-gray-500">/año</span></p><p className="text-xs text-gray-400 mt-1">Base {money(contrato.precio_anual)} + {iva.toFixed(2)}% IVA</p></div>
            </div>

            <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
              <div className="rounded-xl bg-symbio-beige p-4"><p className="text-xs text-gray-500 mb-1">Permanencia</p><p className="font-bold text-symbio-black">{contrato.permanencia_meses ?? 0} meses</p></div>
              <div className="rounded-xl bg-symbio-beige p-4"><p className="text-xs text-gray-500 mb-1">Fecha del contrato</p><p className="font-bold text-symbio-black flex items-center gap-2"><CalendarDays size={15} className="text-symbio-red" />{dateEs(contrato.fecha_contrato)}</p></div>
            </div>

            <div className="rounded-xl bg-symbio-beige p-4">
              <p className="text-xs font-semibold text-gray-500 uppercase tracking-wide mb-3">Módulos adicionales</p>
              <div className="flex flex-wrap gap-2">
                {contrato.incluye_appcc ? <span className="inline-flex items-center gap-1.5 rounded-full bg-blue-100 text-blue-700 px-3 py-1.5 text-xs font-semibold"><BadgeCheck size={13} />APPCC</span> : <span className="text-xs text-gray-400">APPCC no incluido</span>}
                {contrato.incluye_consultoria ? <span className="inline-flex items-center gap-1.5 rounded-full bg-orange-100 text-orange-700 px-3 py-1.5 text-xs font-semibold"><BadgeCheck size={13} />Consultoría</span> : <span className="text-xs text-gray-400">Consultoría no incluida</span>}
              </div>
            </div>

            {contrato.firmado && (
              <div className="rounded-xl bg-green-50 border border-green-100 p-4 sm:p-5">
                <div className="flex items-start gap-3">
                  <div className="w-9 h-9 rounded-full bg-green-100 flex items-center justify-center flex-shrink-0"><UserRound size={18} className="text-green-700" /></div>
                  <div className="flex-1">
                    <p className="font-bold text-green-800">Firmado por {contrato.firmado_por || '—'}</p>
                    <p className="text-sm text-green-700 mt-0.5">{contrato.firmado_cargo || 'Cargo no indicado'}{contrato.firmado_dni ? ` · DNI/NIF ${contrato.firmado_dni}` : ''}</p>
                    <div className="flex flex-wrap gap-x-5 gap-y-1 mt-3 text-sm text-green-700">
                      <span className="inline-flex items-center gap-1.5"><MapPin size={14} className="text-symbio-red" />{contrato.lugar_firma || 'Lugar no indicado'}</span>
                      <span className="inline-flex items-center gap-1.5"><CalendarDays size={14} />{dateEs(contrato.fecha_firma)}</span>
                    </div>
                  </div>
                </div>
              </div>
            )}
          </div>
        </section>
      )}

      <div className="card bg-symbio-beige border-0"><p className="text-sm text-gray-600">Para cambiar de plan o contratar contacta con <a href="mailto:admin@cookinup.es" className="text-symbio-red font-semibold">admin@cookinup.es</a></p></div>
    </div>
  )
}
