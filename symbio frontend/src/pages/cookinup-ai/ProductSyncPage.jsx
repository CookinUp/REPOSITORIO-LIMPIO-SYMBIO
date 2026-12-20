import { useEffect, useRef, useState } from 'react'
import { Link } from 'react-router-dom'
import api from '../../utils/api'
import useAuthStore from '../../hooks/useAuthStore'
import { useImporterEntitlement, prepareCameraImage } from './IntelligentImporterPage'
import { searchKey, purchasePreview, confirmation } from './productSyncModel.mjs'

const endpoint = '/cookinup-ai/productsync'
const roles = ['admin', 'management', 'chef_ejecutivo']
const fields = [['name', 'Nombre'], ['reference', 'Referencia'], ['quantity', 'Cantidad en documento'], ['unit', 'Unidad en documento'], ['format_quantity', 'Cantidad por formato'], ['format_unit', 'Unidad del formato'], ['price', 'Precio del documento'], ['discount', 'Descuento (%)'], ['vat', 'IVA (%)']]
const priceOptions = [['', 'Sin determinar'], ['net_format', 'Por formato, sin IVA'], ['gross_format', 'Por formato, con IVA'], ['line_total', 'Total de línea (no aplicable directamente)']]
const discountOptions = [['', 'Sin determinar'], ['before_discount', 'El precio aún no incluye el descuento'], ['after_discount', 'El precio ya incluye el descuento']]
const emptySupplier = { mode: 'none', id: '', name: '' }
const describe = (error, fallback) => error.response?.data?.error || (error.response ? fallback : error.message || fallback)
const jsonOptions = { headers: { 'Content-Type': 'application/json' }, timeout: 120000 }
function rowIssues(response, rowNumbers) {
  const entries = Array.isArray(response?.issues) ? response.issues : response?.conflict ? [{ ...response.conflict, message: response.error }] : []
  return entries.map(issue => ({ row: issue.index == null ? null : rowNumbers[issue.index], name: issue.name, message: issue.message }))
}

function ValidationNotice({ notice, onClose, onGo }) {
  const dialog = useRef(null)
  useEffect(() => {
    if (notice && !dialog.current.open) dialog.current.showModal()
    if (!notice && dialog.current.open) dialog.current.close()
  }, [notice])
  return <dialog ref={dialog} aria-labelledby="productsync-aviso-titulo" className="w-[calc(100%-2rem)] max-w-xl rounded-xl border border-red-300 bg-white p-5 shadow-xl backdrop:bg-black/50" onCancel={onClose}>
    {notice && <div className="space-y-4">
      <h2 id="productsync-aviso-titulo" className="text-lg font-bold text-red-900">No puedes guardar el lote todavía</h2>
      <p>{notice.message}</p>
      {notice.issues.length > 0 && <ul className="space-y-3">{notice.issues.map((i,n) => <li key={n} className="rounded border border-red-200 bg-red-50 p-3 text-sm">
        <p className="font-bold">{i.row != null ? `Fila ${i.row}` : 'Incidencia del lote'}{i.name && ` · ${i.name}`}</p>
        <p>{i.message}</p>
        {i.row != null && <button type="button" className="mt-1 font-semibold underline" onClick={() => onGo(i.row)}>Ir a corregir fila {i.row}</button>}
      </li>)}</ul>}
      <button type="button" className="btn-primary" autoFocus onClick={onClose}>Volver a la revisión</button>
    </div>}
  </dialog>
}

function CatalogSearch({ label, items, value, onChange, initial = '' }) {
  const [query, setQuery] = useState(initial)
  const current = items.find(item => String(item.id) === value)
  const key = searchKey(query)
  const matches = key ? items.filter(item => searchKey(item.name).includes(key)).slice(0, 25) : []
  return <div className="space-y-1">
    <label className="block text-sm">{label}<input className="input-field" value={query} onChange={e => setQuery(e.target.value)} placeholder="Escribe parte del nombre" /></label>
    {current && <p className="text-sm">Seleccionado: <strong>{current.name}</strong> (#{current.id}) <button type="button" className="underline" onClick={() => onChange('')}>Quitar</button></p>}
    {key && <ul className="max-h-40 overflow-y-auto rounded border border-gray-200 text-sm">
      {!matches.length && <li className="p-2">No hay coincidencias.</li>}
      {matches.map(item => <li key={item.id}><button type="button" className="w-full p-2 text-left hover:bg-gray-100" onClick={() => { onChange(String(item.id)); setQuery('') }}>{item.name} (#{item.id})</button></li>)}
    </ul>}
  </div>
}

function RowEditor({ row, catalog, onChange, errors }) {
  const product = row.action === 'update' ? catalog.find(p => String(p.id) === row.target) : null
  const preview = purchasePreview(row, product)
  const select = (key, label, options) => <label className="block text-sm">{label}<select className="input-field" value={row[key] ?? ''} onChange={e => onChange({ [key]: e.target.value })}>{options.map(([value, text]) => <option key={value} value={value}>{text}</option>)}</select></label>
  return <article id={`productsync-fila-${row.rowNumber}`} tabIndex={-1} className={`card space-y-3 scroll-mt-20 ${errors.length ? 'border-2 border-red-600 ring-1 ring-red-200' : ''}`}>
    <h3 className="font-semibold">Fila {row.rowNumber} · {row.name || 'Producto sin nombre'}</h3>
    {errors.length > 0 && <div className="rounded border border-red-300 bg-red-50 p-3 text-sm text-red-900">
      <strong>Pendiente de corregir y validar</strong>
      <ul className="list-disc pl-5">{errors.map((message, i) => <li key={i}>{message}</li>)}</ul>
    </div>}
    {select('action', 'Decisión', [['skip', 'Omitir'], ['create', 'Crear producto'], ['update', 'Actualizar existente']])}
    {row.action === 'update' && <CatalogSearch label="Buscar en el catálogo" items={catalog} value={row.target} initial={row.name} onChange={target => onChange({ target })} />}
    {row.action !== 'skip' && <>
      <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
        {fields.map(([key, label]) => <label key={key} className="block text-sm">{label}<input className="input-field" value={row[key] ?? ''} onChange={e => onChange({ [key]: e.target.value })} /></label>)}
        {select('price_basis', 'Qué representa el precio', priceOptions)}
        {select('discount_basis', 'Estado del descuento', discountOptions)}
      </div>
      <p className="text-sm">Precio de compra neto calculado por formato: <strong>{preview ? `${preview.net.toLocaleString('es-ES', { maximumFractionDigits: 4 })} € / ${preview.size} ${preview.unit}` : 'No calculable con los datos actuales'}</strong>.</p>
      {product && <p className="text-sm">Precio de compra actual en catálogo: {product.purchase_cost ?? 'No indicado'}{product.purchase_cost != null && ' €'}.</p>}
      <label className="flex items-center gap-2 text-sm"><input type="checkbox" checked={row.apply_master_price} onChange={e => onChange({ apply_master_price: e.target.checked })} /> Aplicar al precio maestro y recalcular escandallos dependientes</label>
    </>}
  </article>
}

export default function ProductSyncPage() {
  const user = useAuthStore(state => state.user)
  const [quota, reloadQuota] = useImporterEntitlement()
  const allowed = roles.includes(user?.role) && Boolean(user?.mod_products) && quota?.enabled === true
  const [catalog, setCatalog] = useState(null)
  const [catalogError, setCatalogError] = useState('')
  const [revision, refresh] = useState(0)
  const [camera, setCamera] = useState(false)
  const [file, setFile] = useState(null)
  const [consent, setConsent] = useState(false)
  const [rows, setRows] = useState(null)
  const [supplier, setSupplier] = useState(emptySupplier)
  const [detected, setDetected] = useState('')
  const [busy, setBusy] = useState(false)
  const [error, setError] = useState('')
  const [issues, setIssues] = useState([])
  const [notice, setNotice] = useState(null)
  const [result, setResult] = useState(null)
  const [review, setReview] = useState(null)
  const [uncertain, setUncertain] = useState(false)
  const request = useRef(null)
  const active = useRef(false)

  useEffect(() => {
    if (!allowed) return
    const ctrl = new AbortController()
    setCatalog(null)
    setCatalogError('')
    api.get(endpoint, { signal: ctrl.signal }).then(({ data }) => setCatalog(data)).catch(e => {
      if (!ctrl.signal.aborted) setCatalogError(describe(e, 'No se pudo cargar el catálogo.'))
    })
    return () => ctrl.abort()
  }, [allowed, revision, user?.id])

  function resetFile(next) {
    setFile(next); setRows(null); setSupplier(emptySupplier); setDetected(''); setError(''); setIssues([]); setReview(null); request.current = null
  }

  async function analyze(event) {
    event.preventDefault()
    if (active.current || !file || !consent || !catalog || !quota?.day_remaining || !quota?.month_remaining) return
    active.current = true; setBusy(true); setError(''); setIssues([]); setReview(null); setRows(null)
    try {
      const upload = camera ? await prepareCameraImage(file, 'captura-productsync.jpg') : file
      const csv = /\.csv$/i.test(upload.name)
      if (!upload.size || upload.size > (csv ? 24000 : 7 * 1024 * 1024)) throw new Error(csv ? 'El CSV está vacío o supera 24 000 bytes. Divide el documento.' : 'El archivo está vacío o supera 7 MiB.')
      if (!request.current) request.current = crypto.randomUUID()
      const data = new FormData()
      data.append('document', upload)
      data.append('consent', '1')
      data.append('request_id', request.current)
      const response = await api.post(`${endpoint}?action=preview`, data, { timeout: 120000 })
      const parsed = response.data.document
      if (!Array.isArray(parsed?.products) || !parsed.products.length) throw new Error('No se encontraron productos. Comprueba que el documento sea legible.')
      const name = parsed.supplier ?? ''
      const matches = name ? catalog.suppliers.filter(p => searchKey(p.name) === searchKey(name)) : []
      setDetected(name)
      setSupplier(matches.length === 1 ? { mode: 'existing', id: String(matches[0].id), name } : { ...emptySupplier, name })
      setRows(parsed.products.map((row, i) => {
        const found = catalog.products.filter(p => searchKey(p.name) === searchKey(row.name))
        return { ...row, rowNumber: i + 1, action: 'skip', target: found.length === 1 ? String(found[0].id) : '', apply_master_price: false }
      }))
      request.current = null
    } catch (e) { setError(describe(e, 'No se pudo analizar el documento.')) }
    finally { active.current = false; setBusy(false); reloadQuota() }
  }

  function goToRow(number) {
    setNotice(null)
    requestAnimationFrame(() => {
      const row = document.getElementById(`productsync-fila-${number}`)
      if (row) { row.focus({ preventScroll: true }); row.scrollIntoView({ block: 'start' }) }
    })
  }

  function showFailure(message, response, rowNumbers) {
    const next = rowIssues(response, rowNumbers)
    // Keep the last row markers if the server could not check the rows (e.g. connection error).
    if (next.length) setIssues(next)
    setError(message)
    setNotice({ message, issues: next })
  }

  async function prepare() {
    if (active.current || !catalog) return
    active.current = true; setBusy(true); setError('')
    let rowNumbers = []
    try {
      // The PHP contract validates every selected line and reports errors together.
      const prepared = confirmation(rows, supplier, catalog.products, { serverValidation: true })
      rowNumbers = prepared.rowNumbers
      const body = JSON.stringify({ operation: crypto.randomUUID(), ...prepared.payload })
      const { data } = await api.post(`${endpoint}?action=validate`, body, jsonOptions)
      if (data?.success === false) {
        showFailure(data.error || 'Revisa las incidencias del lote.', data, rowNumbers)
        return
      }
      if (data?.success !== true || data.validated !== true) throw new Error('El servidor no confirmó la validación. Revisa que el frontend y el PHP sean de la misma versión. No se ha enviado el lote a guardar.')
      setIssues([])
      setReview({ body, rowNumbers, warnings: data.warnings ?? [], supplier: supplier.mode === 'new' ? supplier.name : catalog.suppliers.find(item => String(item.id) === supplier.id)?.name })
    } catch (e) {
      showFailure(e.response?.data?.error || (e.request || e.response ? 'No se pudo validar el lote. No se ha enviado a guardar. Reintenta o avisa al administrador si persiste.' : e.message), e.response?.data, rowNumbers)
    } finally { active.current = false; setBusy(false) }
  }

  async function save() {
    if (!review || active.current) return
    active.current = true; setBusy(true); setError(''); setIssues([])
    try {
      const { data } = await api.post(`${endpoint}?action=confirm`, review.body, { headers: { 'Content-Type': 'application/json' }, timeout: 120000 })
      if (data?.success !== true || !Array.isArray(data.saved)) throw new Error('Respuesta de confirmación no reconocida.')
      setResult(data); setReview(null); setRows(null); setUncertain(false); refresh(x => x + 1)
    } catch (e) {
      const response = e.response?.data
      const rejected = [403, 409, 413, 415, 422, 429].includes(e.response?.status) && response?.success === false
      setUncertain(!rejected)
      setError(rejected ? describe(e, 'No se guardó el lote.') : 'No se pudo confirmar el resultado. Reintenta esta misma confirmación; no crees otro lote.')
      if (rejected) {
        showFailure(describe(e, 'No se guardó el lote.'), response, review.rowNumbers)
        setReview(null)
      }
    } finally { active.current = false; setBusy(false) }
  }

  const body = review ? JSON.parse(review.body) : null
  return <div className="mx-auto max-w-6xl space-y-5">
    <ValidationNotice notice={notice} onClose={() => setNotice(null)} onGo={goToRow} />
    <header><Link className="text-sm underline" to="/cookinup-ai">← Cookin’Up AI</Link><h1 className="text-2xl font-bold">ProductSync</h1><p>Revisa y confirma los productos antes de modificar el catálogo.</p></header>
    {!roles.includes(user?.role) || !user?.mod_products ? <p className="card">No tienes permiso para usar ProductSync.</p> : !quota ? <p role="status">Comprobando licencia…</p> : quota.error ? <p role="alert">No se pudo comprobar la licencia. <button type="button" className="underline" onClick={reloadQuota}>Reintentar</button></p> : !allowed ? <p className="card">ProductSync no está disponible con la licencia actual.</p> : <>
      <section className="card text-sm" aria-label="Cuota compartida"><p><strong>{quota.month_used} de {quota.month_limit}</strong> interpretaciones mensuales usadas o en curso · {quota.month_remaining} disponibles este mes · {quota.day_remaining} hoy. Renovación: {quota.reset} (UTC).</p>{quota.warn && <p className="font-semibold">Has alcanzado al menos el 80 % del límite mensual o diario.</p>}{(!quota.day_remaining || !quota.month_remaining) && <p>Cuota agotada para nuevos análisis. Puedes revisar y guardar el lote ya interpretado.</p>}</section>
      {catalogError && <p role="alert">{catalogError} <button className="underline" type="button" onClick={() => refresh(x => x + 1)}>Recargar catálogo</button></p>}
      {!catalog && !catalogError && <p role="status">Cargando catálogo…</p>}
      {error && <p className="card text-red-800" role="alert">{error}</p>}
      {issues.length > 0 && <section className="card text-red-800" aria-label="Incidencias del lote"><ul>{issues.map((i, n) => <li key={n}>{i.row != null && <><button type="button" className="underline font-semibold" onClick={() => goToRow(i.row)}>Fila {i.row}</button> · </>}{i.name ? `${i.name}: ` : ''}{i.message}</li>)}</ul></section>}
      {result && <section className="card space-y-2" role="status"><h2 className="font-semibold">Resultado de la última confirmación</h2><p>{result.saved?.length ?? 0} productos guardados. {result.cascade?.bases ?? 0} recetas base y {result.cascade?.fichas ?? 0} fichas recalculadas.</p>{result.cascade?.warnings?.length > 0 && <ul className="list-disc pl-5">{result.cascade.warnings.map((warning, i) => <li key={i}>{warning}</li>)}</ul>}</section>}
      <form className="card" onSubmit={analyze} aria-busy={busy}><fieldset disabled={busy || Boolean(review)} className="space-y-3">
        <legend className="font-semibold">1. Selecciona un documento</legend>
        <label className="flex gap-2"><input type="checkbox" checked={camera} onChange={e => { setCamera(e.target.checked); resetFile(null) }} /> Usar cámara</label>
        <label className="block">{camera ? 'Fotografía' : 'PDF, DOCX, XLSX de una hoja, CSV, JPG o PNG'}<input key={String(camera)} required className="input-field" type="file" accept={camera ? 'image/*' : '.pdf,.docx,.xlsx,.csv,.jpg,.jpeg,.png'} capture={camera ? 'environment' : undefined} onChange={e => resetFile(e.target.files?.[0] ?? null)} /></label>
        <label className="flex gap-2"><input type="checkbox" required checked={consent} onChange={e => setConsent(e.target.checked)} /> Autorizo el tratamiento externo del documento con los servicios de análisis de Cookin’Up AI.</label>
        <button className="btn-primary" disabled={!catalog || !quota.day_remaining || !quota.month_remaining}>{busy && !review ? 'Analizando…' : 'Analizar documento'}</button>
      </fieldset></form>
      {rows && catalog && <fieldset disabled={busy || Boolean(review)} className="space-y-4">
        <legend className="font-semibold">2. Revisa el proveedor y las filas detectadas</legend>
        <section className="card space-y-2">
          {detected && <p>Proveedor detectado: <strong>{detected}</strong></p>}
          <label className="block">Proveedor del lote<select className="input-field" value={supplier.mode} onChange={e => setSupplier({ ...supplier, mode: e.target.value })}><option value="none">No asignar a productos nuevos</option><option value="existing">Elegir existente</option>{catalog.can_create_supplier && <option value="new">Crear proveedor</option>}</select></label>
          {supplier.mode === 'existing' && <CatalogSearch label="Buscar proveedor" items={catalog.suppliers} value={supplier.id} initial={detected} onChange={id => setSupplier({ ...supplier, id })} />}
          {supplier.mode === 'new' && <label className="block">Nombre del nuevo proveedor<input className="input-field" maxLength={150} value={supplier.name} onChange={e => setSupplier({ ...supplier, name: e.target.value })} /></label>}
          <p className="text-sm">Los productos existentes conservan su proveedor. La creación se ejecuta al confirmar el lote.</p>
        </section>
        {rows.map(row => <RowEditor key={row.rowNumber} row={row} catalog={catalog.products} errors={issues.filter(i => i.row === row.rowNumber).map(i => i.message)} onChange={patch => setRows(current => current.map(other => other.rowNumber === row.rowNumber ? { ...other, ...patch } : other))} />)}
        <button type="button" className="btn-outline" onClick={() => { setError(''); refresh(x => x + 1) }}>Actualizar catálogo y sus versiones</button>{' '}
        <button type="button" className="btn-primary" onClick={prepare}>{busy ? 'Validando lote…' : 'Validar lote sin guardar'}</button>
        {issues.length > 0 && <p className="mt-2 text-sm font-semibold text-red-900">Las filas marcadas seguirán señaladas hasta que el servidor vuelva a comprobarlas. Corrígelas y pulsa Validar lote sin guardar.</p>}
      </fieldset>}
      {body && <section className="card space-y-2" aria-label="Confirmación del lote" aria-busy={busy}>
        <h2 className="font-semibold">3. Confirma los cambios</h2>
        <p>Validación superada. Aún no se ha guardado el lote. El servidor comprobará los datos otra vez al confirmar.</p>
        {review.warnings.length > 0 && <section aria-label="Advertencias antes de guardar" className="rounded border border-amber-400 p-3"><h3 className="font-semibold">Advertencias: revísalas antes de confirmar</h3><ul className="list-disc pl-5">{review.warnings.map((warning, i) => <li key={i}>{warning}</li>)}</ul></section>}
        {review.supplier && <p>Proveedor: {review.supplier}{body.new_supplier && ' (nuevo)'}</p>}
        <ul className="list-disc pl-5">{body.products.map((p, i) => <li key={i}>Fila {review.rowNumbers[i]} · {p.action === 'create' ? 'Crear' : `Actualizar #${p.id}`} · {p.name}{p.apply_master_price && ' · Cambiar precio maestro'}</li>)}</ul>
        <button type="button" className="btn-primary" disabled={busy} onClick={save}>{busy ? 'Guardando…' : uncertain ? 'Reintentar la misma confirmación' : 'Confirmar y guardar lote'}</button>{' '}
        {!uncertain && <button type="button" className="btn-outline" disabled={busy} onClick={() => setReview(null)}>Volver a editar</button>}
      </section>}
    </>}
  </div>
}
