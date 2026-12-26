import { useEffect, useState } from 'react'
import { CreditCard, FileSignature, Download, CheckCircle, Clock, Building2, CalendarDays, MapPin, UserRound, BadgeCheck, Store } from 'lucide-react'
import AiLicenseSummary, { aiSnapshot } from '../cookinup-ai/AiLicenseSummary'
import api from '../../utils/api'

const money = value => value === null || value === undefined || value === '' ? '—' : `${Number(value).toLocaleString('es-ES', { minimumFractionDigits: 2, maximumFractionDigits: 2 })} €`
const yesNo = value => value == null ? '—' : Number(value) === 1 ? 'Sí' : 'No'
const record = value => value == null || value === '' ? '—' : value
function Details({ items }) {
  return <dl className="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">{items.map(([label,value]) => <div className="rounded-xl bg-symbio-beige p-3" key={label}><dt className="text-xs text-gray-500">{label}</dt><dd className="break-words font-semibold text-sm">{record(value)}</dd></div>)}</dl>
}
const dateEs = value => {
  const iso = /^\d{4}-\d{2}-\d{2}/.exec(String(value ?? ''))?.[0]
  if (!iso) return '—'
  const date = new Date(`${iso}T00:00:00Z`)
  return Number.isNaN(date.getTime()) || date.toISOString().slice(0, 10) !== iso
    ? '—'
    : date.toLocaleDateString('es-ES', { timeZone: 'UTC' })
}
const limit = value => value === null || Number(value) === -1 ? '∞' : record(value)

function licensePeriod(license, daysLeft) {
  if (license.status === 'demo') {
    if (daysLeft == null || !Number.isFinite(Number(daysLeft))) return 'Duración de la demo no indicada'
    const days = Number(daysLeft)
    if (days <= 0) return 'Demo expirada'
    return days === 1 ? '1 día restante de demo' : `${days} días restantes de demo`
  }
  const start = dateEs(license.current_period_start)
  const end = dateEs(license.current_period_end)
  if (start !== '—' && end !== '—') return `Periodo de licencia: del ${start} al ${end}`
  if (start !== '—') return `Inicio del periodo de licencia: ${start}`
  if (end !== '—') return `Fin del periodo de licencia: ${end}`
  return 'Fechas del periodo de licencia no indicadas'
}

export default function LicensePage() {
  const [license, setLicense] = useState(null)
  const [daysLeft, setDaysLeft] = useState(null)
  const [history, setHistory] = useState([])
  const [contractMoney, setContractMoney] = useState(null)
  const [ai, setAi] = useState(null)
  const [contrato, setContrato] = useState(null)
  const [loading, setLoading] = useState(true)
  const [details,setDetails] = useState(null)
  const [selected,setSelected] = useState(null)
  const [problem,setProblem] = useState('')
  const [revision, setRevision] = useState(0)
  const [opening, setOpening] = useState(false)

  useEffect(() => {
    const controller = new AbortController()
    api.get('/licenses/my-license', { params:{view:'tenant-admin'}, signal: controller.signal })
      .then(r => { if (controller.signal.aborted) return; setContractMoney(r.data.contract_money); setHistory(r.data.contract_history || []); setAi(r.data.cookinup_ai); setLicense(r.data.license); setDaysLeft(r.data.daysLeft); setContrato(r.data.contrato || null); setDetails(r.data) })
      .catch(() => { if (!controller.signal.aborted) setProblem('No se pudo cargar la licencia. Inténtalo de nuevo.') })
      .finally(() => { if (!controller.signal.aborted) setLoading(false) })
    return () => controller.abort()
  }, [revision])

  if (loading) return <div className="flex justify-center py-20"><div className="spinner w-10 h-10" /></div>
  if (!license) return <div className="card space-y-3 text-gray-600">
    <h1 className="text-xl font-bold text-symbio-black">Mi Licencia</h1>
    <p role={problem ? 'alert' : undefined}>{problem || 'No se encontró información de licencia.'}</p>
    {problem && <button type="button" className="btn-primary" onClick={() => { setProblem(''); setLoading(true); setRevision(value => value + 1) }}>Reintentar</button>}
  </div>

  const statusMap = { demo: { label: 'Demo', cls: 'badge-yellow' }, active: { label: 'Activa', cls: 'badge-green' }, grace_period: { label: 'Gracia', cls: 'badge-orange' }, suspended: { label: 'Suspendida', cls: 'badge-red' }, pending_verification: { label: 'Pendiente', cls: 'badge-gray' } }
  const st = statusMap[license.status] || { label: license.status, cls: 'badge-gray' }
  const modules = [['Productos', license.mod_products], ['Proveedores', license.mod_suppliers], ['Recetas', license.mod_recipes], ['Cartas', license.mod_menus_carta], ['Eventos', license.mod_events], ['Operativas', license.mod_operations], ['Inventario', license.mod_inventory], ['Clientes', license.mod_clients], ['Presupuestos', license.mod_budgets], ['APPCC', license.mod_appcc_registros], ['Consultoría', license.mod_consultoria]]
  const market = details?.market_current
  const doc = history.find(item => Number(item.id) === Number(selected)) || contrato || history[0]
  const totals = doc === contrato ? contractMoney : doc?.contract_money
  const savedAi = aiSnapshot(doc?.cookinup_ai_snapshot)
  const extra = Number(savedAi?.payable_monthly_eur ?? 0)
  const iva = totals?.vat
  const monthlyVat = totals?.monthly_with_vat
  const annualVat = totals?.annual_with_vat
  const openDocument = async () => {
    if (!doc?.id || opening) return
    setProblem('')
    setOpening(true)
    try {
      const {data}=await api.get(`/superadmin/contrato-pdf/${doc.id}`,{params:{view:'tenant-admin'},responseType:'blob'})
      const url=URL.createObjectURL(data)
      const link=document.createElement('a'); link.href=url; link.target='_blank'; link.rel='noopener noreferrer'; link.click()
      setTimeout(()=>URL.revokeObjectURL(url),30000)
    } catch { setProblem('No se pudo abrir el documento. Comprueba que tu sesión siga activa e inténtalo de nuevo.') }
    finally { setOpening(false) }
  }

  return (
    <div className="space-y-6 animate-fade-in">
      <h1 className="text-2xl font-bold text-symbio-black">Mi Licencia</h1>
      {problem && <p className="card text-red-800" role="alert">{problem}</p>}
      <div className="card">
        <div className="flex items-start justify-between flex-wrap gap-4"><div><div className="flex items-center gap-3 mb-2"><CreditCard size={24} className="text-symbio-red" /><h2 className="text-xl font-bold">{license.plan_name}</h2><span className={st.cls}>{st.label}</span></div><p className="text-gray-500 text-sm">{licensePeriod(license, daysLeft)}</p></div></div>
        <div className="grid grid-cols-2 sm:grid-cols-3 gap-4 mt-6"><div className="bg-symbio-beige rounded-xl p-4"><p className="text-xs text-gray-500 mb-1">Usuarios</p><p className="text-2xl font-bold">{record(license.current_users)}<span className="text-sm text-gray-400">/{limit(license.max_users)}</span></p></div><div className="bg-symbio-beige rounded-xl p-4"><p className="text-xs text-gray-500 mb-1">Restaurantes</p><p className="text-2xl font-bold">{record(license.current_restaurants)}<span className="text-sm text-gray-400">/{limit(license.max_restaurants)}</span></p></div><div className="bg-symbio-beige rounded-xl p-4"><p className="text-xs text-gray-500 mb-1">Dispositivos/usuario</p><p className="text-2xl font-bold">{limit(license.max_devices)}</p></div></div>
        <div className="mt-6"><p className="text-sm font-semibold text-gray-700 mb-3">Módulos de la licencia actual</p><div className="flex flex-wrap gap-2">{modules.map(([name, active]) => <span key={name} className={Number(active) === 1 ? 'badge-green' : 'badge-gray'}>{name} · {active == null || active === '' ? 'No indicado' : Number(active) === 1 ? 'Incluido' : 'No incluido'}</span>)}</div></div>
        <section className="mt-6 space-y-3"><h3 className="font-bold">Datos y condiciones de la licencia</h3>
          <Details items={[
            ['Titular',details?.client?.company_name],['Nombre comercial',details?.client?.nombre_comercial],['NIF/CIF',details?.client?.tax_id],['Dirección',[details?.client?.address,details?.client?.postal_code,details?.client?.city,details?.client?.province,details?.client?.country].filter(Boolean).join(', ')],['Correo de contacto',details?.client?.email],
            ['Código de plan',license.plan_code],['Ciclo de facturación',({monthly:'Mensual',yearly:'Anual'})[license.billing_cycle] || license.billing_cycle],['Alta',dateEs(license.created_at)],['Inicio del periodo',dateEs(license.current_period_start)],['Fin del periodo',dateEs(license.current_period_end)],...(license.status === 'demo' ? [['Fin de prueba',dateEs(license.demo_ends_at)]] : []),
            ['Plan al mes, sin IVA',money(details?.license_money?.base_monthly)],['Plan al año, sin IVA',money(details?.license_money?.base_annual)],['Complementos al mes, sin IVA',money(details?.license_money?.monthly_addons)],['Total de licencia mensual, sin IVA',money(details?.license_money?.monthly)],['Total de licencia anual, sin IVA',money(details?.license_money?.annual)]
          ]}/>
        </section>
        <div className="mt-4">{ai ? <AiLicenseSummary ai={ai} vat={contractMoney?.vat} title="Cookin’Up AI Esencial · Licencia actual" /> : <p className="rounded-xl bg-symbio-beige p-4 text-sm">Cookin’Up AI Esencial no contratado.</p>}</div>
      </div>

      <section className="card space-y-3" aria-labelledby="my-license-market">
        <h2 id="my-license-market" className="font-bold flex items-center gap-2"><Store size={20} className="text-symbio-red" />Symbio Market · Estado actual</h2>
        {market?.blocked ? <p className="rounded-xl bg-symbio-beige p-4 text-sm">Acceso bloqueado por SuperAdmin. Contacta con <a className="underline" href="mailto:admin@cookinup.es">admin@cookinup.es</a> para solicitar la reactivación.</p> : market ? <>
          <Details items={[
            ['Acceso del administrador', !market.access.active_license ? 'No disponible · Sin licencia activa' : !market.access.available ? 'No disponible · Sin módulos compatibles' : !market.library && !market.community ? 'Sin espacios habilitados' : 'Disponible'],
            ['Biblioteca Cookin’Up', market.library ? 'Habilitada' : 'Deshabilitada'],
            ['Comunidad Symbio', market.community ? 'Habilitada' : 'Deshabilitada'],
            ...(market.access.available ? [['Módulos disponibles', market.access.modules.join(', ')], ['Publicación oficial', market.can_publish_official ? 'Permitida' : 'No permitida']] : []),
          ]}/>
          <p className="text-sm text-gray-500">Preferencias de tu organización. Este estado no modifica lo guardado en tus contratos o anexos.</p>
        </> : <div className="rounded-xl bg-symbio-beige p-4 text-sm space-y-2" role="status">
          <p>No disponible. No se ha podido consultar el estado actual de Market.</p>
          <button type="button" className="btn-secondary btn-sm" disabled={loading} onClick={() => { setProblem(''); setLoading(true); setRevision(value => value + 1) }}>Reintentar</button>
        </div>}
      </section>
      <section className="card space-y-3"><h2 className="font-bold">Contratos y anexos firmados</h2>
        {!history.length ? <p className="text-sm text-gray-500">No hay documentos firmados disponibles.</p> : <ul className="space-y-2">{history.map(item=><li key={item.id} className="flex flex-wrap items-center gap-2 text-sm">
          <button type="button" aria-pressed={Number(doc?.id)===Number(item.id)} className="btn-secondary btn-sm" onClick={()=>{setProblem('');setSelected(item.id)}}>{item.parent_contract_id ? 'Anexo' : 'Contrato'} · {item.numero}</button>
          <span>{dateEs(item.fecha_inicio)} → {item.fecha_fin ? dateEs(item.fecha_fin) : 'Sin fecha de fin indicada'}{Number(contrato?.id)===Number(item.id) ? ' · Documento de referencia' : ''}</span>
        </li>)}</ul>}
      </section>
      {doc && (
        <section className="card overflow-hidden">
          <div className="pb-4 border-b border-gray-100 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div className="flex items-center gap-3">
              <div className="w-11 h-11 rounded-xl bg-red-50 flex items-center justify-center"><FileSignature size={23} className="text-symbio-red" /></div>
              <div><h2 className="text-xl font-bold text-symbio-black">{doc.parent_contract_id ? 'Mi anexo' : 'Mi contrato'}</h2><p className="text-xs text-gray-400">Información contractual de tu licencia SYMBIO</p></div>
              <span className={`ml-1 inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-semibold ${Number(doc.firmado) === 1 ? 'bg-green-100 text-green-700' : 'bg-amber-100 text-amber-700'}`}>
                {Number(doc.firmado) === 1 ? <CheckCircle size={13} /> : <Clock size={13} />}{Number(doc.firmado) === 1 ? 'Firmado' : 'Pendiente'}
              </span>
            </div>
            <button type="button" onClick={openDocument} disabled={opening} className="inline-flex items-center justify-center gap-2 rounded-xl bg-symbio-beige px-4 py-2.5 text-sm font-semibold text-symbio-black hover:bg-[#eadfd4] transition-colors"><Download size={16} />{opening ? 'Abriendo…' : 'Abrir documento imprimible'}</button>
          </div>

          <div className="pt-4 space-y-4">
            <div className="grid grid-cols-1 sm:grid-cols-3 gap-3">
              <div className="rounded-xl bg-symbio-beige p-4"><p className="text-xs text-gray-500 mb-1">Número de contrato</p><p className="font-bold text-symbio-black">{doc.numero || '—'}</p></div>
              <div className="rounded-xl bg-symbio-beige p-4"><p className="text-xs text-gray-500 mb-1">Plan</p><p className="font-bold text-symbio-black uppercase">{doc.plan_nombre || '—'}</p></div>
              <div className="rounded-xl bg-symbio-beige p-4"><p className="text-xs text-gray-500 mb-1">Establecimientos</p><p className="font-bold text-symbio-black flex items-center gap-2"><Building2 size={15} className="text-symbio-red" />{doc.max_restaurantes == null ? '—' : Number(doc.max_restaurantes) === -1 ? 'Sin límite' : doc.max_restaurantes}</p></div>
            </div>

            <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
              <div className="rounded-xl bg-red-50 p-4 border border-red-100"><p className="text-xs text-gray-500">Total mensual</p><p className="text-xl font-bold text-symbio-red mt-1">{money(monthlyVat)}<span className="text-xs font-normal text-gray-500">/mes</span></p><p className="text-xs text-gray-400 mt-1">Base {money(doc.precio_mensual)}{extra ? ` + ${money(extra)} IA` : ''} · {iva == null ? 'IVA no indicado' : `${Number(iva).toFixed(2)} % IVA`}</p></div>
              <div className="rounded-xl bg-red-50 p-4 border border-red-100"><p className="text-xs text-gray-500">Total anual</p><p className="text-xl font-bold text-symbio-red mt-1">{money(annualVat)}<span className="text-xs font-normal text-gray-500">/año</span></p><p className="text-xs text-gray-400 mt-1">Base {money(doc.precio_anual)}{extra ? ` + ${money(12 * extra)} IA` : ''} · {iva == null ? 'IVA no indicado' : `${Number(iva).toFixed(2)} % IVA`}</p></div>
            </div>

            <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
              <div className="rounded-xl bg-symbio-beige p-4"><p className="text-xs text-gray-500 mb-1">Permanencia</p><p className="font-bold text-symbio-black">{doc.permanencia_meses ?? '—'} meses</p></div>
              <div className="rounded-xl bg-symbio-beige p-4"><p className="text-xs text-gray-500 mb-1">Fecha del contrato</p><p className="font-bold text-symbio-black flex items-center gap-2"><CalendarDays size={15} className="text-symbio-red" />{dateEs(doc.fecha_contrato)}</p></div>
            </div>

            <div className="rounded-xl bg-symbio-beige p-4">
              <p className="text-xs font-semibold text-gray-500 uppercase tracking-wide mb-3">Módulos adicionales de este documento</p>
              <div className="flex flex-wrap gap-2">
                {Number(doc.incluye_appcc) === 1 ? <span className="inline-flex items-center gap-1.5 rounded-full bg-blue-100 text-blue-700 px-3 py-1.5 text-xs font-semibold"><BadgeCheck size={13} />APPCC</span> : <span className="text-xs text-gray-400">APPCC no incluido</span>}
                {Number(doc.incluye_consultoria) === 1 ? <span className="inline-flex items-center gap-1.5 rounded-full bg-orange-100 text-orange-700 px-3 py-1.5 text-xs font-semibold"><BadgeCheck size={13} />Consultoría</span> : <span className="text-xs text-gray-400">Consultoría no incluida</span>}
              </div>
            </div>

            <Details items={[
              ['Inicio de vigencia',dateEs(doc.fecha_inicio)],['Fin de vigencia',dateEs(doc.fecha_fin)],['Forma de pago',doc.forma_pago],['Precio unitario del plan, sin IVA',money(doc.precio_mensual_base)],['Total mensual sin IVA',money(totals?.monthly)],['Total anual sin IVA',money(totals?.annual)],['APPCC incluido',yesNo(doc.incluye_appcc)],['Precio de APPCC, sin IVA',Number(doc.incluye_appcc)===1 ? money(doc.precio_appcc) : '—'],['Consultoría incluida',yesNo(doc.incluye_consultoria)],['Precio de consultoría, sin IVA',Number(doc.incluye_consultoria)===1 ? money(doc.precio_consultoria_mod) : '—']
            ]}/>
            {doc.clausulas_adicionales && <section className="rounded-xl bg-symbio-beige p-4"><h3 className="font-semibold">Cláusulas adicionales</h3><p className="whitespace-pre-wrap break-words text-sm">{doc.clausulas_adicionales}</p></section>}
            <section className="rounded-xl bg-symbio-beige p-4 space-y-2" aria-label="Symbio Market en el documento">
              <h3 className="font-semibold">Symbio Market · Información del documento</h3>
              {doc.market_document ? <ul className="text-sm">
                <li>Biblioteca {doc.market_document.library ? 'habilitada' : 'deshabilitada'}</li>
                <li>Comunidad {doc.market_document.community ? 'habilitada' : 'deshabilitada'}</li>
              </ul> : <p className="text-sm text-gray-600">No consta en este documento</p>}
            </section>
            <AiLicenseSummary ai={savedAi} vat={iva} title="Cookin’Up AI Esencial · Condiciones del contrato" />

            {Number(doc.firmado) === 1 && (
              <div className="rounded-xl bg-green-50 border border-green-100 p-4 sm:p-5">
                <div className="flex items-start gap-3">
                  <div className="w-9 h-9 rounded-full bg-green-100 flex items-center justify-center flex-shrink-0"><UserRound size={18} className="text-green-700" /></div>
                  <div className="flex-1">
                    <p className="font-bold text-green-800">Firmado por {doc.firmado_por || '—'}</p>
                    <p className="text-sm text-green-700 mt-0.5">{doc.firmado_cargo || 'Cargo no indicado'}{doc.firmado_dni ? ` · DNI/NIF ${doc.firmado_dni}` : ''}</p>
                    <div className="flex flex-wrap gap-x-5 gap-y-1 mt-3 text-sm text-green-700">
                      <span className="inline-flex items-center gap-1.5"><MapPin size={14} className="text-symbio-red" />{doc.lugar_firma || 'Lugar no indicado'}</span>
                      <span className="inline-flex items-center gap-1.5"><CalendarDays size={14} />{dateEs(doc.fecha_firma)}</span>
                    </div>
                  </div>
                </div>
              </div>
            )}
          </div>
        </section>
      )}

      <div className="card"><p className="text-sm text-gray-600">Para cambiar de plan o contratar contacta con <a href="mailto:admin@cookinup.es" className="text-symbio-red font-semibold">admin@cookinup.es</a></p></div>
    </div>
  )
}
