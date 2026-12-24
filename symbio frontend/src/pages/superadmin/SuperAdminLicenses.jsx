import { useEffect, useState } from 'react'
import { Search, CheckCircle, XCircle, Trash2, ChevronLeft, ChevronRight, RefreshCw, Edit2, X, Eye, Users, Package, Truck, BookOpen, Phone, Mail, Globe, Building2, MapPin, FileText, BookMarked, UserCheck, CreditCard, AlertTriangle } from 'lucide-react'
import { useForm } from 'react-hook-form'
import toast from 'react-hot-toast'
import AiLicenseSummary, { aiSnapshot } from '../cookinup-ai/AiLicenseSummary'
import api from '../../utils/api'
import MarketSettingsPanel from './MarketSettingsPanel'
import Pagination from '../../components/shared/Pagination'

const PLANS = [
  { code: 'demo', name: 'Demo (Gratis)' },
  { code: 'basic', name: 'Plan Symbio Cocineros — 20€/mes' },
  { code: 'empresa_basic', name: 'Symbio One — 50€/mes (hasta 6 usuarios)' },
  { code: 'empresa_premium', name: 'Symbio Enterprise — Escalonado' }
]
const PREMIUM_PLANS = ['empresa_premium']
const STATUS_MAP = { demo: 'badge-yellow', active: 'badge-green', grace_period: 'badge-orange', suspended: 'badge-red', pending_verification: 'badge-gray', cancelled: 'badge-gray', expired: 'badge-gray' }
const STATUS_LABELS = { demo: 'Demo', active: 'Activa', grace_period: 'Gracia', suspended: 'Suspendida', pending_verification: 'Pendiente', cancelled: 'Cancelada', expired: 'Expirada' }
const formatMoney = value => value === null || value === undefined || value === '' ? '—' : `${Number(value).toLocaleString('es-ES', { minimumFractionDigits: 2, maximumFractionDigits: 2 })} €`
const formatDate = value => value ? new Date(`${String(value).slice(0, 10)}T00:00:00`).toLocaleDateString('es-ES') : '—'
const formatComparisonValue = (field, value) => {
  if (value === null || value === undefined || value === '') return '—'
  if (['price_monthly', 'price_annual', 'price_yearly'].includes(field)) return formatMoney(value)
  if (['start_date', 'end_date'].includes(field)) return formatDate(value)
  if (['appcc', 'consultoria'].includes(field)) return Number(value) === 1 ? 'Incluido' : 'No incluido'
  if (field === 'max_restaurants') return Number(value) === -1 ? 'Ilimitado' : String(value)
  return String(value)
}

export default function SuperAdminLicenses() {
  const [licenses, setLicenses] = useState([]); const [total, setTotal] = useState(0); const [stats, setStats] = useState({})
  const [search, setSearch] = useState(''); const [status, setStatus] = useState(''); const [page, setPage] = useState(1); const [loading, setLoading] = useState(true)
  const [modal, setModal] = useState(null); const [saving, setSaving] = useState(false)
  const [detailModal, setDetailModal] = useState(null); const [detailData, setDetailData] = useState(null); const [loadingDetail, setLoadingDetail] = useState(false)
  const [aiAvailable, setAiAvailable] = useState(false)
  const [aiSaveError, setAiSaveError] = useState('')
  const limit = 20
  const { register, handleSubmit, reset, watch, formState: { errors } } = useForm()

  const load = () => { setLoading(true); api.get('/licenses', { params: { search, status, page, limit } }).then(r => { setLicenses(r.data.licenses || []); setTotal(r.data.total || 0); setStats(r.data.stats || {}); setAiAvailable(r.data.cookinup_ai_settings_available === true) }).catch(() => {}).finally(() => setLoading(false)) }
  useEffect(() => { load() }, [search, status, page])

  const openDetail = async (lic) => {
    setDetailModal(lic); setDetailData(null); setLoadingDetail(true)
    try {
      const [detailR, facturasR] = await Promise.all([
        api.get(`/licenses/client-detail?clientId=${lic.client_id}`),
        api.get(`/superadmin/symbio-facturas?client_id=${lic.client_id}`).catch(() => ({ data: { facturas: [], totales: {} } }))
      ])
      setDetailData({ ...detailR.data, facturas: facturasR.data.facturas || [], totalesFac: facturasR.data.totales || {} })
    }
    catch { toast.error('Error al cargar detalle') }
    finally { setLoadingDetail(false) }
  }

  const openActivate = (lic) => { reset({ planCode: lic.plan_code || 'basic', billingCycle: 'monthly', notes: '' }); setModal({ type: 'activate', license: lic }) }
  
  const openEdit = (lic) => { setAiSaveError(''); reset({ planCode: lic.plan_code, status: lic.status, billingCycle: lic.billing_cycle || 'monthly', notes: lic.notes || '', demoEndsAt: lic.demo_ends_at ? lic.demo_ends_at.substring(0,10) : '', currentPeriodEnd: lic.current_period_end ? lic.current_period_end.substring(0,10) : '', isPerpetual: !lic.current_period_end && lic.status === 'active', maxRestaurants: lic.max_restaurants ?? '', modConsultoria: !!lic.mod_consultoria, precioConsultoria: lic.precio_consultoria || 18, modAppccRegistros: !!lic.mod_appcc_registros, precioAppccRegistros: lic.precio_appcc_registros || 25, priceMonthly: lic.price_monthly ?? '', priceYearly: lic.price_yearly ?? '', cookinupAi: { status: 'not_contracted', mode: Number(lic.client_id) === 1 ? 'test' : 'commercial', monthly_price_eur: '12.40', monthly_limit: 200, daily_limit: 30, concurrency_limit: 2, ...lic.cookinup_ai, gross_reference: lic.cookinup_ai ? (Number(lic.cookinup_ai.monthly_price_eur) * 1.21).toFixed(2) : '15.00', open_ended: !lic.cookinup_ai?.ends_on, starts_on: lic.cookinup_ai?.starts_on ?? '', ends_on: lic.cookinup_ai?.ends_on ?? '' } }); setModal({ type: 'edit', license: lic }) }

  const onActivate = async (data) => { setSaving(true); try { await api.put(`/licenses/activate/${modal.license.id}`, data); toast.success(`Licencia activada`); setModal(null); load() } catch (err) { toast.error(err.response?.data?.error || 'Error') } finally { setSaving(false) } }
  const onEdit = async (data) => {
    setAiSaveError(''); setSaving(true)
    try {
      const payload = {
        ...data,
        isPerpetual: !!data.isPerpetual,
        currentPeriodEnd: data.isPerpetual ? '' : (data.currentPeriodEnd || ''),
        maxRestaurants: data.maxRestaurants === '' ? null : Number(data.maxRestaurants),
        modConsultoria: !!data.modConsultoria,
        modAppccRegistros: !!data.modAppccRegistros,
        precioConsultoria: Number(data.precioConsultoria || 0),
        precioAppccRegistros: Number(data.precioAppccRegistros || 0),
        priceMonthly: data.priceMonthly === '' ? null : Number(data.priceMonthly),
        priceYearly: data.priceYearly === '' ? null : Number(data.priceYearly),
      }
      if (!aiAvailable || (!modal.license.cookinup_ai && data.cookinupAi?.status === 'not_contracted')) delete payload.cookinupAi
      if (payload.cookinupAi) {
        const { gross_reference, ...settings } = payload.cookinupAi
        const existing = modal.license.cookinup_ai?.monthly_price_eur
        if (!/^\d{1,7}(?:\.\d{1,2})?$/.test(String(gross_reference))) throw new Error('Indica el precio mensual con IVA con un máximo de dos decimales.')
        const gross = Number(gross_reference)
        if (existing != null && gross === Number((Number(existing) * 1.21).toFixed(2))) settings.monthly_price_eur = String(existing)
        else {
          const net = (gross / 1.21).toFixed(2)
          if (Number((Number(net) * 1.21).toFixed(2)) !== gross) throw new Error('Ese total no se puede representar exactamente con la base de dos decimales. Elige un importe cercano que sí coincida.')
          settings.monthly_price_eur = net
        }
        payload.cookinupAi = settings
      }
      if (payload.cookinupAi?.open_ended) payload.cookinupAi = { ...payload.cookinupAi, ends_on: '' }
      await api.put(`/licenses/${modal.license.id}`, payload)
      toast.success('Licencia actualizada'); setModal(null); load()
    } catch (err) { setAiSaveError(err.response?.data?.error || err.message || 'Error al actualizar la licencia') }
    finally { setSaving(false) }
  }
  const suspend = async (id) => { if (!confirm('¿Suspender esta licencia?')) return; try { await api.put(`/licenses/suspend/${id}`, { reason: 'Suspendida por SuperAdmin' }); toast.success('Licencia suspendida'); load() } catch (err) { toast.error(err.response?.data?.error || 'Error') } }
  const deleteLicense = async (id, company) => { if (!confirm(`¿ELIMINAR la licencia de "${company}" y TODOS sus datos? IRREVERSIBLE.`)) return; try { await api.delete(`/licenses/${id}`); toast.success('Licencia eliminada'); load() } catch (err) { toast.error(err.response?.data?.error || 'Error') } }

  return (
    <div className="space-y-6 animate-fade-in">
      <div className="flex items-center justify-between flex-wrap gap-3">
        <div><h1 className="text-2xl font-bold">Licencias</h1><p className="text-gray-500 text-sm">{total} licencias · {stats.active || 0} activas · {stats.demo || 0} demo</p></div>
        <button onClick={load} className="btn-secondary btn-sm"><RefreshCw size={14} />Actualizar</button>
      </div>
      <div className="flex flex-wrap gap-2">
        {Object.entries({ '': 'Todas', active: 'Activas', demo: 'Demo', grace_period: 'Gracia', suspended: 'Suspendidas', pending_verification: 'Pendientes' }).map(([v, l]) => (
          <button key={v} onClick={() => { setStatus(v); setPage(1) }} className={`px-3 py-1.5 rounded-lg text-sm font-medium transition-colors ${status === v ? 'bg-symbio-red text-white' : 'bg-white text-gray-600 hover:bg-symbio-beige'}`}>{l}</button>
        ))}
      </div>
      <div className="relative"><Search size={16} className="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400" /><input value={search} onChange={e => { setSearch(e.target.value); setPage(1) }} placeholder="Buscar empresa o email..." className="input-field pl-9" /></div>

      {loading ? <div className="flex justify-center py-12"><div className="spinner w-10 h-10" /></div> : (
        <div className="table-container"><table className="table">
          <thead><tr><th>Empresa</th><th>Admin</th><th>Plan</th><th>Estado</th><th>Usuarios</th><th>Vence</th><th>Acciones</th></tr></thead>
          <tbody>{licenses.map(l => (
            <tr key={l.id}>
              <td className="font-medium">{l.company_name}</td>
              <td className="text-gray-500 text-xs">{l.admin_email || l.client_email}</td>
              <td className="text-sm">{l.plan_name}</td>
              <td><span className={STATUS_MAP[l.status] || 'badge-gray'}>{STATUS_LABELS[l.status] || l.status}</span></td>
              <td className="text-center">{l.user_count}</td>
              <td className="text-xs">
                {l.status === 'demo' && l.demo_ends_at ? (() => {
                  const daysLeft = Math.ceil((new Date(l.demo_ends_at) - new Date()) / 86400000)
                  return <span className={daysLeft <= 0 ? 'text-red-600 font-semibold' : daysLeft <= 2 ? 'text-yellow-600 font-semibold' : 'text-gray-400'}>
                    {new Date(l.demo_ends_at).toLocaleDateString('es-ES')}{daysLeft <= 0 ? ' ⚠️' : daysLeft <= 2 ? ' ⏰' : ''}
                  </span>
                })() : l.status === 'active' && l.current_period_end ? (
                  <span className="text-gray-400">{new Date(l.current_period_end).toLocaleDateString('es-ES')}</span>
                ) : l.status === 'active' && !l.current_period_end ? (
                  <span className="text-gray-400">∞</span>
                ) : <span className="text-gray-300">—</span>}
              </td>
              <td><div className="flex gap-1 flex-wrap">
                <button onClick={() => openDetail(l)} className="btn-secondary btn-sm py-1 px-2 text-xs"><Eye size={12} />Ver</button>
                {l.status !== 'active' && <button onClick={() => openActivate(l)} className="btn-primary btn-sm py-1 px-2 text-xs"><CheckCircle size={12} />Activar</button>}
                <button onClick={() => openEdit(l)} className="btn-outline btn-sm py-1 px-2 text-xs"><Edit2 size={12} />Editar</button>
                {['active','demo','grace_period'].includes(l.status) && <button onClick={() => suspend(l.id)} className="btn-secondary btn-sm py-1 px-2 text-xs"><XCircle size={12} />Suspender</button>}
                <button onClick={() => deleteLicense(l.id, l.company_name)} className="btn-danger btn-sm py-1 px-2 text-xs"><Trash2 size={12} /></button>
              </div></td>
            </tr>
          ))}
          {licenses.length === 0 && <tr><td colSpan={7} className="text-center py-8 text-gray-400">No hay licencias con estos filtros</td></tr>}
          </tbody>
        </table></div>
      )}

      <Pagination page={page} total={total} limit={limit} onPageChange={setPage} />

      {/* Modal Ver Licencia */}
      {detailModal && (
        <div className="fixed inset-0 z-50 bg-black/50 flex items-start justify-center p-4 overflow-y-auto">
          <div className="bg-white rounded-2xl shadow-symbio-lg w-full max-w-2xl my-4">
            <div className="flex items-center justify-between p-5 border-b">
              <div>
                <h2 className="text-lg font-bold">{detailModal.company_name}</h2>
                <p className="text-sm text-gray-500">{detailModal.plan_name} · {detailModal.email}</p>
              </div>
              <div className="flex items-center gap-2">
                <button onClick={() => { const token = localStorage.getItem('accessToken'); window.open(`/api/superadmin/informe-cliente-individual-pdf?token=${token}&client_id=${detailModal.client_id}`, '_blank') }} className="btn-secondary btn-sm" title="PDF ficha cliente"><FileText size={14} />PDF</button>
                <button onClick={() => { setDetailModal(null); window.location.href = `/superadmin/billing?client_id=${detailModal.client_id}&action=new_invoice` }} className="btn-outline btn-sm text-xs" title="Nueva factura para este cliente"><CreditCard size={14} />Nueva factura</button>
                <button onClick={() => setDetailModal(null)} className="text-gray-400 hover:text-gray-600"><X size={20} /></button>
              </div>
            </div>
            <div className="p-5 space-y-4 max-h-[80vh] overflow-y-auto">
              {loadingDetail ? (
                <div className="flex justify-center py-8"><div className="spinner w-8 h-8" /></div>
              ) : detailData ? (
                <div className="space-y-4">
                  {/* Panel negro - datos licencia */}
                  {/* Alerta demo próxima a expirar */}
                  <MarketSettingsPanel clientId={detailModal.client_id} />
                  {detailModal.status === 'demo' && detailModal.demo_ends_at && (() => {
                    const daysLeft = Math.ceil((new Date(detailModal.demo_ends_at) - new Date()) / 86400000)
                    if (daysLeft <= 2) return (
                      <div className={`rounded-xl p-3 mb-3 flex items-center gap-2 text-sm font-medium ${daysLeft <= 0 ? 'bg-red-100 text-red-700 border border-red-300' : 'bg-yellow-100 text-yellow-700 border border-yellow-300'}`}>
                        <AlertTriangle size={16} />
                        {daysLeft <= 0 ? '⚠️ Demo EXPIRADA — El cliente ya no puede acceder' : `⚠️ Demo expira en ${daysLeft} día${daysLeft === 1 ? '' : 's'} (${new Date(detailModal.demo_ends_at).toLocaleDateString('es-ES')})`}
                      </div>
                    )
                    return null
                  })()}
                  <div className="bg-symbio-black rounded-xl p-4 text-white">
                    <div className="grid grid-cols-2 sm:grid-cols-3 gap-3 text-sm">
                      <div>
                        <p className="text-gray-400 text-xs">Plan</p>
                        <p className="font-semibold">{detailModal.plan_name}</p>
                      </div>
                      <div>
                        <p className="text-gray-400 text-xs">Estado</p>
                        <p className={`font-semibold ${detailModal.status === 'active' ? 'text-green-400' : detailModal.status === 'demo' ? 'text-yellow-400' : 'text-red-400'}`}>{detailModal.status}</p>
                      </div>
                      <div>
                        <p className="text-gray-400 text-xs">Inicio</p>
                        <p className="font-semibold">{detailModal.created_at ? new Date(detailModal.created_at).toLocaleDateString('es-ES') : '—'}</p>
                      </div>
                      <div>
                        <p className="text-gray-400 text-xs">Vence</p>
                        <p className={`font-semibold ${
                          detailModal.status === 'demo' && detailModal.demo_ends_at && new Date(detailModal.demo_ends_at) < new Date() ? 'text-red-400' :
                          detailModal.status === 'demo' && detailModal.demo_ends_at && (new Date(detailModal.demo_ends_at) - new Date()) < 2*86400000 ? 'text-yellow-400' : ''
                        }`}>
                          {detailModal.status === 'demo'
                            ? (detailModal.demo_ends_at ? new Date(detailModal.demo_ends_at).toLocaleDateString('es-ES') : '—')
                            : (detailModal.current_period_end ? new Date(detailModal.current_period_end).toLocaleDateString('es-ES') : '∞')
                          }
                        </p>
                      </div>
                      <div>
                        <p className="text-gray-400 text-xs">Tarifa base mensual</p>
                        <p className="font-semibold">{detailModal.price_monthly > 0 ? `${parseFloat(detailModal.price_monthly).toFixed(2)} €` : 'Coste 0'}</p>
                      </div>
                      <div>
                        <p className="text-gray-400 text-xs">Facturación</p>
                        <p className="font-semibold">{detailModal.billing_cycle === 'yearly' ? 'Anual' : 'Mensual'}</p>
                      </div>
                      <div>
                        <p className="text-gray-400 text-xs">Consultoría</p>
                        <p className="font-semibold">{detailModal.mod_consultoria ? `✓ ${detailModal.precio_consultoria || 18} €/mes` : '—'}</p>
                      </div>
                      <div>
                        <p className="text-gray-400 text-xs">APPCC Reg.</p>
                        <p className="font-semibold">{detailModal.mod_appcc_registros ? `✓ ${detailModal.precio_appcc_registros || 25} €/rest.` : '—'}</p>
                      </div>
                      <div>
                        <p className="text-gray-400 text-xs">Máx. restaurantes</p>
                        <p className="font-semibold">{detailModal.max_restaurants === -1 ? '∞' : (detailModal.max_restaurants || '—')}</p>
                      </div>
                    </div>
                    {detailModal.notes && <p className="text-xs text-gray-400 mt-3 border-t border-gray-700 pt-3">{detailModal.notes}</p>}
                  </div>

                  <AiLicenseSummary ai={detailData.cookinup_ai} vat={detailData.contract_money?.vat} title="Cookin’Up AI Esencial · Licencia actual" />
                  <AiLicenseSummary ai={aiSnapshot(detailData.contract?.cookinup_ai_snapshot)} vat={detailData.contract_money?.vat} title="Cookin’Up AI Esencial · Condiciones del contrato" />
                  {detailData.license_money && <section className="rounded-xl border border-symbio-beige-dark bg-symbio-beige p-4 text-sm"><p className="font-semibold">Totales de la licencia con complementos · sin IVA</p><p>{formatMoney(detailData.license_money.monthly)} / mes · {formatMoney(detailData.license_money.annual)} / año</p>{detailData.license_money.monthly_addons == null && <p>No hay un número finito de restaurantes para calcular el importe comparable.</p>}</section>}
                  {/* Contrato del cliente */}
                  {detailData.contract && (() => {
                    const contract = detailData.contract
                    const contractMoney = detailData.contract_money
                    const discrepancies = detailData.contractDiscrepancies || []
                    return <div className="bg-white border border-gray-200 rounded-xl p-4">
                      <div className="flex items-start justify-between gap-3 mb-3">
                        <div><p className="font-semibold text-sm flex items-center gap-2"><FileText size={14} className="text-symbio-red" />Contrato del cliente</p><p className="text-xs text-gray-500 mt-1">{contract.numero || 'Sin número'} · {contract.firmado ? 'Firmado' : 'Pendiente de firma'}</p></div>
                        <button type="button" onClick={() => { const token = localStorage.getItem('accessToken'); window.open(`/api/superadmin/contrato-pdf/${contract.id}?token=${encodeURIComponent(token || '')}`, '_blank', 'noopener,noreferrer') }} className="btn-secondary btn-sm"><FileText size={13}/>Ver contrato</button>
                      </div>
                      {discrepancies.length > 0 && <div className="bg-amber-50 border border-amber-300 rounded-xl p-3 mb-4">
                        <p className="font-bold text-sm text-amber-800 flex items-center gap-2"><AlertTriangle size={15}/>Discordancia entre licencia y contrato</p>
                        <p className="text-xs text-amber-700 mt-1 mb-2">Revisa estos datos antes de facturar, renovar o modificar la licencia.</p>
                        <div className="space-y-1.5">{discrepancies.map(item => <div key={item.field} className="text-xs text-amber-900 bg-white/70 rounded-lg px-2.5 py-2"><span className="font-semibold">{item.label}:</span> licencia <strong>{formatComparisonValue(item.field, item.licenseValue)}</strong> · contrato <strong>{formatComparisonValue(item.field, item.contractValue)}</strong></div>)}</div>
                      </div>}
                      {discrepancies.length === 0 && <div className="bg-green-50 border border-green-200 rounded-lg px-3 py-2 mb-4 text-xs text-green-700 flex items-center gap-2"><CheckCircle size={14}/>Los datos comparables coinciden con la licencia.</div>}
                      <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3 text-sm">
                        <div><p className="text-xs text-gray-500">Plan contractual</p><p className="font-medium">{contract.plan_nombre || '—'}</p></div>
                        <div><p className="text-xs text-gray-500">Total mensual sin IVA</p><p className="font-medium">{formatMoney(contractMoney?.monthly)}</p></div>
                        <div><p className="text-xs text-gray-500">Total anual sin IVA</p><p className="font-medium">{formatMoney(contractMoney?.annual)}</p></div>
                        <div><p className="text-xs text-gray-500">IVA</p><p className="font-medium">{contract.iva_porcentaje == null ? '—' : `${Number(contract.iva_porcentaje).toFixed(2)} %`}</p></div>
                        <div><p className="text-xs text-gray-500">Restaurantes</p><p className="font-medium">{Number(contract.max_restaurantes) === -1 ? 'Ilimitados' : (contract.max_restaurantes ?? '—')}</p></div>
                        <div><p className="text-xs text-gray-500">Permanencia</p><p className="font-medium">{contract.permanencia_meses == null ? '—' : `${contract.permanencia_meses} meses`}</p></div>
                        <div><p className="text-xs text-gray-500">Inicio</p><p className="font-medium">{formatDate(contract.fecha_inicio)}</p></div>
                        <div><p className="text-xs text-gray-500">Fin</p><p className="font-medium">{formatDate(contract.fecha_fin)}</p></div>
                        <div><p className="text-xs text-gray-500">Forma de pago</p><p className="font-medium">{contract.forma_pago || '—'}</p></div>
                        <div><p className="text-xs text-gray-500">APPCC</p><p className="font-medium">{Number(contract.incluye_appcc) === 1 ? `Incluido · ${formatMoney(contract.precio_appcc)}` : 'No incluido'}</p></div>
                        <div><p className="text-xs text-gray-500">Consultoría</p><p className="font-medium">{Number(contract.incluye_consultoria) === 1 ? `Incluida · ${formatMoney(contract.precio_consultoria_mod)}` : 'No incluida'}</p></div>
                        {contract.firmado ? <div><p className="text-xs text-gray-500">Firma</p><p className="font-medium">{contract.firmado_por || '—'} · {formatDate(contract.fecha_firma)}</p></div> : <div><p className="text-xs text-gray-500">Estado de firma</p><p className="font-medium text-amber-700">Pendiente</p></div>}
                      </div>
                      {contract.notas && <p className="text-xs text-gray-600 mt-3 pt-3 border-t"><span className="font-semibold">Notas:</span> {contract.notas}</p>}
                    </div>
                  })()}

                  {/* Datos del propietario */}
                  {detailData.client && (
                    <div className="bg-symbio-beige rounded-xl p-4">
                      <p className="font-semibold text-sm mb-2 flex items-center gap-2"><Building2 size={14} className="text-symbio-red" />Datos del propietario</p>
                      <div className="grid grid-cols-1 sm:grid-cols-2 gap-2 text-sm">
                        <div><span className="text-gray-500 text-xs">Empresa:</span> <span className="font-medium">{detailData.client.company_name}</span></div>
                        {detailData.client.nombre_comercial && <div><span className="text-gray-500 text-xs">Comercial:</span> <span className="font-medium">{detailData.client.nombre_comercial}</span></div>}
                        {detailData.client.tax_id && <div><span className="text-gray-500 text-xs">NIF/CIF:</span> <span className="font-medium">{detailData.client.tax_id}</span></div>}
                        {detailData.client.email && <div><span className="text-gray-500 text-xs">Email:</span> <span className="font-medium">{detailData.client.email}</span></div>}
                        {detailData.client.phone && <div><span className="text-gray-500 text-xs">Teléfono:</span> <span className="font-medium">{detailData.client.phone}</span></div>}
                        {detailData.client.address && <div className="sm:col-span-2"><span className="text-gray-500 text-xs">Dirección:</span> <span className="font-medium">{detailData.client.address}{detailData.client.city ? `, ${detailData.client.city}` : ''}{detailData.client.province ? ` (${detailData.client.province})` : ''}</span></div>}
                        {detailData.client.payment_method && <div><span className="text-gray-500 text-xs">Método pago:</span> <span className="font-medium capitalize">{detailData.client.payment_method}</span></div>}
                        {detailData.client.iban && <div className="sm:col-span-2"><span className="text-gray-500 text-xs">IBAN:</span> <span className="font-medium font-mono text-xs">{detailData.client.iban}</span></div>}
                        {detailData.client.banco && <div><span className="text-gray-500 text-xs">Banco:</span> <span className="font-medium">{detailData.client.banco}</span></div>}
                        {detailData.client.titular_cuenta && <div><span className="text-gray-500 text-xs">Titular:</span> <span className="font-medium">{detailData.client.titular_cuenta}</span></div>}
                      </div>
                    </div>
                  )}


                  {/* Restaurantes */}
                  {detailData.restaurants?.length > 0 && (
                    <div>
                      <p className="font-semibold text-sm mb-2 flex items-center gap-2"><Building2 size={14} className="text-symbio-red" />Restaurantes ({detailData.restaurants.length})</p>
                      <div className="space-y-1.5">
                        {detailData.restaurants.map(r => (
                          <div key={r.id} className="flex items-center justify-between p-2.5 bg-symbio-beige rounded-lg text-sm">
                            <div>
                              <p className="font-medium">{r.name}</p>
                              {(r.city || r.address) && <p className="text-xs text-gray-500">{r.address}{r.city ? `, ${r.city}` : ''}</p>}
                            </div>
                            <div className="flex items-center gap-2">
                              {r.capacity_diners > 0 && <span className="text-xs text-gray-500">{r.capacity_diners} comensales</span>}
                              <span className={`badge text-xs ${r.is_active ? 'badge-green' : 'badge-red'}`}>{r.is_active ? 'Activo' : 'Inactivo'}</span>
                            </div>
                          </div>
                        ))}
                      </div>
                    </div>
                  )}

                  {/* Usuarios */}
                  <div>
                    <p className="font-semibold text-sm mb-2 flex items-center gap-2"><Users size={14} className="text-symbio-red" />Usuarios ({detailData.users?.length || 0})</p>
                    <div className="space-y-1.5">
                      {(detailData.users || []).map(u => (
                        <div key={u.id} className="flex items-center gap-3 p-2.5 bg-symbio-beige rounded-lg">
                          <div className="w-8 h-8 rounded-full bg-symbio-red flex items-center justify-center text-white text-xs font-bold flex-shrink-0 overflow-hidden">
                            {u.avatar_url ? <img src={u.avatar_url} alt="" className="w-8 h-8 object-cover" /> : (u.first_name?.[0] || 'U').toUpperCase()}
                          </div>
                          <div className="min-w-0 flex-1">
                            <p className="text-sm font-medium truncate">{u.first_name} {u.last_name}</p>
                            <p className="text-xs text-gray-500 truncate">{u.email}{u.restaurant_name ? ` · ${u.restaurant_name}` : ''}</p>
                          </div>
                          <div className="flex items-center gap-1.5 flex-shrink-0">
                            <span className={`badge text-xs ${u.role === 'admin' ? 'badge-blue' : u.role === 'chef' ? 'badge-orange' : 'badge-gray'}`}>{u.role}</span>
                            <span className={`badge text-xs ${u.is_active ? 'badge-green' : 'badge-red'}`}>{u.is_active ? 'Activo' : 'Inactivo'}</span>
                            {u.last_login_at && <span className="text-xs text-gray-400 hidden sm:block">{new Date(u.last_login_at).toLocaleDateString('es-ES')}</span>}
                          </div>
                        </div>
                      ))}
                    </div>
                  </div>

                  {/* Clientes de negocio */}
                  {detailData.businessClients?.length > 0 && (
                    <div>
                      <p className="font-semibold text-sm mb-2 flex items-center gap-2"><UserCheck size={14} className="text-symbio-red" />Clientes ({detailData.businessClients.length})</p>
                      <div className="space-y-1.5">
                        {detailData.businessClients.map(bc => (
                          <div key={bc.id} className="flex items-center justify-between p-2.5 bg-symbio-beige rounded-lg text-sm">
                            <div>
                              <p className="font-medium">{bc.name}</p>
                              {bc.email && <p className="text-xs text-gray-500">{bc.email}</p>}
                            </div>
                            {bc.nif && <span className="text-xs text-gray-400">{bc.nif}</span>}
                          </div>
                        ))}
                      </div>
                    </div>
                  )}

                  {/* Facturación */}
                  <div className="bg-white border border-gray-200 rounded-xl p-4">
                    <p className="font-semibold text-sm mb-3 flex items-center gap-2"><CreditCard size={14} className="text-symbio-red" />Facturación</p>
                    {/* KPIs */}
                    <div className="grid grid-cols-3 gap-2 mb-3">
                      <div className="bg-blue-50 rounded-lg p-2 text-center">
                        <p className="text-xs text-blue-600">Total facturado</p>
                        <p className="font-bold text-blue-800 text-sm">{parseFloat(detailData.totalesFac?.total_facturado||0).toLocaleString('es-ES',{minimumFractionDigits:2})} €</p>
                      </div>
                      <div className="bg-green-50 rounded-lg p-2 text-center">
                        <p className="text-xs text-green-600">Cobrado</p>
                        <p className="font-bold text-green-800 text-sm">{parseFloat(detailData.totalesFac?.total_cobrado||0).toLocaleString('es-ES',{minimumFractionDigits:2})} €</p>
                      </div>
                      <div className="bg-red-50 rounded-lg p-2 text-center">
                        <p className="text-xs text-red-600">Pendiente</p>
                        <p className="font-bold text-red-800 text-sm">{parseFloat(detailData.totalesFac?.total_pendiente||0).toLocaleString('es-ES',{minimumFractionDigits:2})} €</p>
                      </div>
                    </div>
                    {/* Últimas facturas */}
                    {detailData.facturas?.length > 0 ? (
                      <div className="space-y-1.5">
                        <p className="text-xs text-gray-500 font-medium">Últimas facturas:</p>
                        {detailData.facturas.slice(0,5).map(f => (
                          <div key={f.id} className="flex items-center justify-between p-2 bg-gray-50 rounded-lg text-xs">
                            <div>
                              <span className="font-mono text-gray-400">{f.numero}</span>
                              <span className="ml-2 text-gray-600">{f.descripcion || 'Factura'}</span>
                            </div>
                            <div className="flex items-center gap-2">
                              <span className="font-semibold">{parseFloat(f.total||0).toFixed(2)} €</span>
                              <span className={`badge text-xs ${f.estado==='pagada'?'badge-green':f.estado==='vencida'?'badge-red':'badge-yellow'}`}>{f.estado}</span>
                              {f.fecha_pago && <span className="text-gray-400">{new Date(f.fecha_pago).toLocaleDateString('es-ES')}</span>}
                            </div>
                          </div>
                        ))}
                      </div>
                    ) : (
                      <p className="text-xs text-gray-400 text-center py-2">Sin facturas registradas</p>
                    )}
                  </div>

                  {detailData.client?.notes && (
                    <div className="bg-gray-50 rounded-xl p-3">
                      <p className="text-xs text-gray-500 mb-1">Notas</p>
                      <p className="text-sm text-gray-700">{detailData.client.notes}</p>
                    </div>
                  )}
                </div>
              ) : <p className="text-gray-500 text-center py-4">No se pudo cargar la información</p>}
            </div>
          </div>
        </div>
      )}

      {/* Modal Activar */}
      {modal?.type === 'activate' && (
        <div className="fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-4">
          <div className="bg-white rounded-2xl shadow-symbio-lg w-full max-w-md">
            <div className="flex items-center justify-between p-6 border-b"><div><h2 className="text-lg font-bold">Activar licencia</h2><p className="text-sm text-gray-500">{modal.license.company_name}</p></div><button onClick={() => setModal(null)}><X size={20} /></button></div>
            <div className="px-6 pt-4"><MarketSettingsPanel clientId={modal.license.client_id} /></div>
            <form onSubmit={handleSubmit(onActivate)} className="p-6 space-y-4">
              <div><label className="label">Plan *</label><select {...register('planCode', { required: 'Selecciona un plan' })} className={`input-field ${errors.planCode ? 'input-error' : ''}`}>{PLANS.map(p => <option key={p.code} value={p.code}>{p.name}</option>)}</select>{errors.planCode && <p className="error-msg">{errors.planCode.message}</p>}</div>
              <div><label className="label">Facturación</label><select {...register('billingCycle')} className="input-field"><option value="monthly">Mensual</option><option value="yearly">Anual (10% descuento)</option></select></div>
              <div><label className="label">Notas internas</label><textarea {...register('notes')} rows={2} placeholder="Ej: Pago recibido..." className="input-field resize-none" /></div>
              <div className="flex gap-3 pt-2"><button type="button" onClick={() => setModal(null)} className="btn-secondary flex-1">Cancelar</button><button type="submit" disabled={saving} className="btn-primary flex-1">{saving ? <div className="spinner w-5 h-5" /> : 'Activar licencia'}</button></div>
            </form>
          </div>
        </div>
      )}

      {/* Modal Editar */}
      {modal?.type === 'edit' && (
        <div className="fixed inset-0 z-50 bg-black/50 flex items-start justify-center p-4 overflow-y-auto">
          <div className="bg-white rounded-2xl shadow-symbio-lg w-full max-w-lg my-4">
            <div className="flex items-center justify-between p-5 border-b"><div><h2 className="text-lg font-bold">Editar licencia</h2><p className="text-sm text-gray-500">{modal.license.company_name}</p></div><button onClick={() => setModal(null)}><X size={20} /></button></div>
            <form onSubmit={handleSubmit(onEdit)} className="p-5 space-y-4 max-h-[75vh] overflow-y-auto">
              <div><label className="label">Plan</label><select {...register('planCode')} className="input-field">{PLANS.map(p => <option key={p.code} value={p.code}>{p.name}</option>)}</select></div>
              <div><label className="label">Estado</label><select {...register('status')} className="input-field"><option value="demo">Demo</option><option value="active">Activa</option><option value="grace_period">Periodo de gracia</option><option value="suspended">Suspendida</option><option value="pending_verification">Pendiente verificación</option><option value="cancelled">Cancelada</option><option value="expired">Expirada</option></select></div>
              <div><label className="label">Facturación</label><select {...register('billingCycle')} className="input-field"><option value="monthly">Mensual</option><option value="yearly">Anual</option></select></div>
               <div className="grid grid-cols-2 gap-3">
                 <div><label className="label">Fin demo</label><input {...register('demoEndsAt')} type="date" className="input-field" /></div>
                 <div>
                   <p className="label">Inicio del período de licencia</p>
                   <p className="input-field bg-gray-50">{formatDate(modal.license.current_period_start)}</p>
                   {!modal.license.current_period_start && modal.license.activated_at && (
                     <p className="mt-1 text-xs text-gray-600">Activación registrada: {formatDate(modal.license.activated_at)}. Inicio del período no registrado.</p>
                   )}
                   {!modal.license.current_period_start && !modal.license.activated_at && (
                     <p className="mt-1 text-xs text-gray-600">Inicio del período no registrado.</p>
                   )}
                 </div>
                 <div>
                   <label className="label">Fin periodo</label>
                   <input {...register('currentPeriodEnd')} type="date" className="input-field" disabled={watch('isPerpetual')} />
                   <label className="flex items-center gap-2 mt-2 cursor-pointer">
                     <input type="checkbox" {...register('isPerpetual')} className="w-4 h-4 accent-symbio-red" />
                     <span className="text-xs text-gray-600">Licencia perpetua (sin fecha de fin ∞)</span>
                   </label>
                 </div>
               </div>
               <div>
                 <label className="label">Límite de restaurantes</label>
                 <input {...register('maxRestaurants')} type="number" min="-1" placeholder="-1 = ilimitado" className="input-field" />
                 <p className="text-xs text-gray-400 mt-1">-1 = ilimitado · Premium escalonado: 3 rest.=55€, 5 rest.=49€, +5=39€/rest.</p>
               </div>
               {/* Precios personalizados */}
               <div className="bg-blue-50 border border-blue-200 rounded-xl p-3">
                 <p className="text-xs font-bold text-blue-800 mb-2">💰 Precio personalizado (sobreescribe el del plan)</p>
                 <div className="grid grid-cols-2 gap-2">
                   <div>
                     <label className="label text-xs">Precio mensual (€)</label>
                     <input {...register('priceMonthly')} type="number" step="0.01" min="0" placeholder="0 = coste 0" className="input-field text-sm" />
                   </div>
                   <div>
                     <label className="label text-xs">Precio anual (€)</label>
                     <input {...register('priceYearly')} type="number" step="0.01" min="0" placeholder="0 = coste 0" className="input-field text-sm" />
                   </div>
                 </div>
                 <p className="text-xs text-blue-600 mt-1">Deja en 0 para clientes de coste 0 (no computan en facturación)</p>
               </div>
               {/* Módulo de Consultoría */}
               {(() => {
                 const planActual = modal?.license?.plan_code
                 const esPremium = PREMIUM_PLANS.includes(planActual)
                 return (
                   <div className={`rounded-xl p-3 border ${esPremium ? 'bg-amber-50 border-amber-200' : 'bg-gray-50 border-gray-200'}`}>
                     <p className="text-xs font-bold text-amber-800 mb-2">🧑‍💼 Módulo de Consultoría</p>
                     {esPremium ? (
                       <>
                         <div className="flex items-center justify-between">
                           <label className="flex items-center gap-2 cursor-pointer">
                             <input type="checkbox" {...register('modConsultoria')} className="w-4 h-4 accent-symbio-red" />
                             <span className="text-sm font-medium">Activar módulo de consultoría</span>
                           </label>
                         </div>
                         <div className="mt-2">
                           <label className="label text-xs">Precio módulo (€/mes + IVA)</label>
                           <input {...register('precioConsultoria')} type="number" step="0.01" defaultValue={18} className="input-field text-sm" />
                         </div>
                         <p className="text-xs text-amber-700 mt-1">Disponible para Symbio Enterprise</p>
                       </>
                     ) : (
                       <div className="text-center py-2">
                         <p className="text-xs text-gray-500 mb-1">⚠️ Solo disponible para clientes <strong>Symbio Enterprise</strong></p>
                         <p className="text-xs text-gray-400">Este cliente debe actualizar su plan para acceder al módulo de consultoría.</p>
                       </div>
                     )}
                   </div>
                 )
               })()}
               {/* Módulo APPCC Registros */}
               <div className="rounded-xl p-3 border bg-green-50 border-green-200">
                 <p className="text-xs font-bold text-green-800 mb-2">📋 Módulo Registros APPCC</p>
                 <div className="flex items-center justify-between">
                   <label className="flex items-center gap-2 cursor-pointer">
                     <input type="checkbox" {...register('modAppccRegistros')} className="w-4 h-4 accent-symbio-red" />
                     <span className="text-sm font-medium">Activar módulo de registros APPCC</span>
                   </label>
                 </div>
                 <div className="mt-2">
                   <label className="label text-xs">Precio por restaurante (€/mes + IVA)</label>
                   <input {...register('precioAppccRegistros')} type="number" step="0.01" defaultValue={25} className="input-field text-sm" />
                 </div>
                 <p className="text-xs text-green-700 mt-1">Registros de temperaturas, limpieza, aceites, plagas... 25€/restaurante/mes</p>
               </div>

               <section className="rounded-xl border border-symbio-beige-dark p-3 space-y-3">
                 <h3 className="font-bold">Cookin’Up AI Esencial</h3>
                 {aiSaveError && <p role="alert" className="rounded border border-red-200 p-2 text-sm text-red-800">{aiSaveError}</p>}
                 {!aiAvailable ? <p className="text-sm text-gray-600">Configuración no disponible: falta instalar la migración del complemento.</p> : <>
                   <p className="text-xs text-gray-600">La vigencia y el estado controlan el acceso. Los límites se comparten entre las dos herramientas. Guardar esta licencia no emite una factura.</p>
                   <div className="grid gap-3 sm:grid-cols-2">
                     <label className="text-sm">Contratación y estado<select className="input-field" {...register('cookinupAi.status')}><option value="not_contracted">No contratado</option><option value="active">Contratado · Activo</option><option value="suspended">Contratado · Suspendido</option><option value="cancelled">Cancelado</option></select></label>
                     <label className="text-sm">Modalidad<select className="input-field" {...register('cookinupAi.mode')}>
                       {Number(modal.license.client_id) !== 1 && <option value="commercial">Comercial</option>}<option value="test">Pruebas</option>
                     </select></label>
                     <label className="text-sm">Precio de referencia por cliente (€ al mes, IVA de referencia del 21 % incluido)<input className="input-field" type="number" min="0" step="0.01" {...register('cookinupAi.gross_reference')} /></label>
                     <label className="text-sm">Interpretaciones mensuales<input className="input-field" type="number" min="1" {...register('cookinupAi.monthly_limit')} /></label>
                     <label className="text-sm">Interpretaciones diarias<input className="input-field" type="number" min="1" {...register('cookinupAi.daily_limit')} /></label>
                     <label className="text-sm">Procesos simultáneos<input className="input-field" type="number" min="1" {...register('cookinupAi.concurrency_limit')} /></label>
                     <label className="text-sm">Inicio<input className="input-field" type="date" {...register('cookinupAi.starts_on')} /></label>
                     <div className="space-y-1"><label className="flex items-center gap-2 text-sm"><input type="checkbox" {...register('cookinupAi.open_ended')} />Sin fecha de fin</label>{!watch('cookinupAi.open_ended') && <label className="text-sm">Fin<input className="input-field" type="date" {...register('cookinupAi.ends_on', { required: !watch('cookinupAi.open_ended') })} />{errors.cookinupAi?.ends_on && <span className="text-red-700">Indica una fecha de fin.</span>}</label>}</div>
                   </div>
                   <p className="text-sm">Incluye Importador Inteligente de Recetas y ProductSync en una sola contratación. Referencia: 15 € al mes por cliente, IVA incluido; el contrato usa su propio tipo de IVA.</p>
                   {watch('cookinupAi.mode') === 'test' && <p className="text-sm font-semibold">Modalidad de pruebas: sin importe facturable. El precio de referencia se conserva.</p>}
                 </>}
               </section>
               <div><label className="label">Notas internas</label><textarea {...register('notes')} rows={2} placeholder="Ej: Pago recibido..." className="input-field resize-none" /></div>
               <MarketSettingsPanel clientId={modal.license.client_id} edit />
               <div className="flex gap-3 pt-2"><button type="button" onClick={() => setModal(null)} className="btn-secondary flex-1">Cancelar</button><button type="submit" disabled={saving} className="btn-primary flex-1">{saving ? <div className="spinner w-5 h-5" /> : 'Guardar cambios'}</button></div>
             </form>
           </div>
         </div>
       )}
     </div>
   )
}
