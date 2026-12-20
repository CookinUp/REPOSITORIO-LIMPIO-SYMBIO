import { useEffect, useRef, useState } from 'react'
import { Link, Navigate } from 'react-router-dom'
import useAuthStore from '../../hooks/useAuthStore'
import api from '../../utils/api'
import ImportRecipeDecision from '../../components/shared/ImportRecipeDecision'

export function useImporterEntitlement() {
  const user = useAuthStore(state => state.user)
  const [result, setResult] = useState(null)
  const [revision, reload] = useState(0)
  useEffect(() => {
    if (!user || user.role === 'superadmin') return
    const ctrl = new AbortController()
    api.get('/cookinup-ai/entitlement', { signal:ctrl.signal }).then(({data}) => setResult({id:user.id,data})).catch(() => {
      if (!ctrl.signal.aborted) setResult({id:user.id,data:{error:true}})
    })
    return () => ctrl.abort()
  }, [user, revision])
  return [user && result?.id === user.id ? result.data : null, () => reload(v=>v+1)]
}

const sources = [['file', 'Subir archivo'], ['camera', 'Capturar fotografía'], ['text', 'Pegar texto']]
const CAMERA_BYTES = 900 * 1024

export async function prepareCameraImage(file, filename = 'captura-receta.jpg') {
  if (!/^image\//.test(file.type) || file.size > 32 * 1024 * 1024) throw new Error('La cámara debe entregar una imagen de hasta 32 MiB.')
  const url = URL.createObjectURL(file)
  try {
    const image = new Image()
    image.src = url
    try { await image.decode() } catch { throw new Error('No se pudo leer la foto. Prueba a guardar la imagen como JPG o PNG.') }
    if (!image.naturalWidth || !image.naturalHeight) throw new Error('No se pudo leer la foto.')
    const canvas = window.document.createElement('canvas')
    const context = canvas.getContext('2d', { alpha: false })
    if (!context) throw new Error('El navegador no puede preparar la foto. Reduce su tamaño antes de subirla.')
    for (const [edge, quality] of [[2200, 0.86], [1800, 0.80], [1500, 0.72], [1200, 0.68]]) {
      const scale = Math.min(1, edge / Math.max(image.naturalWidth, image.naturalHeight))
      canvas.width = Math.max(1, Math.round(image.naturalWidth * scale))
      canvas.height = Math.max(1, Math.round(image.naturalHeight * scale))
      context.fillStyle = '#fff'
      context.fillRect(0, 0, canvas.width, canvas.height)
      context.drawImage(image, 0, 0, canvas.width, canvas.height)
      const blob = await new Promise(resolve => canvas.toBlob(resolve, 'image/jpeg', quality))
      if (blob?.type === 'image/jpeg' && blob.size <= CAMERA_BYTES) return new File([blob], filename, { type: 'image/jpeg' })
    }
    throw new Error('No se pudo reducir la foto manteniendo una resolución útil. Prueba a fotografiar solo la zona del texto.')
  } finally { URL.revokeObjectURL(url) }
}

function OmitLine({ checked, onChange, label = 'No guardar esta línea' }) {
  return <label className="flex items-center gap-2 text-sm text-gray-700"><input type="checkbox" checked={Boolean(checked)} onChange={e => onChange(e.target.checked)} />{label}</label>
}

function RecipeEditor({ original, index, user, photos, names }) {
  const [draft, setDraft] = useState(() => ({ ...original,
    nombre_receta: original.nombre_receta ?? '', rendimiento: original.rendimiento ?? '',
    porciones: original.rendimiento?.match(/^([1-9][0-9]{0,5})\s+(?:porciones?|raciones?|personas?)$/i)?.[1] ?? '',
    ingredientes: original.ingredientes.map(i => ({ ...i, cantidad: i.cantidad ?? '', unidad: i.unidad ?? '' })),
    elaboracion: original.elaboracion.map(text => ({ text })), observaciones: original.observaciones.map(text => ({ text })),
  }))
  const [photo, setPhoto] = useState('')
  const [omitYield, setOmitYield] = useState(false)
  const updateLine = (key, i, property, value) => setDraft(prev => ({ ...prev, [key]: prev[key].map((line,j) => i === j ? { ...line, [property]: value } : line) }))
  const [status, setStatus] = useState({})
  const [decision, setDecision] = useState(null)
  const role = user?.role
  const canBase = ['admin','management','chef_ejecutivo','chef'].includes(role) && Boolean(Number(user?.mod_recipes)) && (user?.license_status ?? user?.licenseStatus) !== 'grace_period'
  const canFicha = canBase && role !== 'chef'
  const field = (key, value) => setDraft(prev => ({ ...prev, [key]: value }))
  const ingredient = (i, key, value) => setDraft(prev => ({ ...prev, ingredientes: prev.ingredientes.map((item,j) => i === j ? { ...item, [key]: value } : item) }))
  async function save(e) {
    e.preventDefault()
    const type = e.nativeEvent.submitter?.value
    if (status.busy || status.saved || status.unknown || !canBase || !['base','ficha'].includes(type) || (type === 'ficha' && !canFicha)) return
    const ingredients = draft.ingredientes.flatMap(({ omit, ...item }, i) => omit ? [] : [{ item, i }])
    const quantity = /^\d{1,6}(?:[.,]\d{1,4})?$/
    const missing = ingredients.findIndex(({ item: i }) => !i.nombre.trim() || !quantity.test(i.cantidad.trim()) || Number(i.cantidad.trim().replace(',','.')) <= 0)
    if (missing >= 0 || !/^[1-9][0-9]{0,5}$/.test(draft.porciones.trim())) {
      setStatus({ error: missing >= 0 ? `Revisa el nombre y la cantidad del ingrediente ${ingredients[missing].i + 1}. Usa una cantidad positiva con hasta cuatro decimales.` : 'Indica el número entero de porciones.' })
      return
    }
    {
      const includedText = lines => lines.filter(line => !line.omit).map(line => line.text).join('\n')
      const recipe = { ...draft, rendimiento: omitYield ? '' : draft.rendimiento, ingredientes: ingredients.map(({ item }) => item), elaboracion: includedText(draft.elaboracion), observaciones: includedText(draft.observaciones) }
      setDecision({ type, recipe }); setStatus({})
    }
  }
  async function create(name, operation) {
    const { type, recipe } = decision
    try {
      const { data } = await api.post('/cookinup-ai/recipe-save', { type, recipe: { ...recipe, nombre_receta: name }, operation })
      if (!data?.success || !data.id) throw new Error('Sin confirmación')
      let photoError = ''
      if (type === 'ficha' && photo !== '') {
        try {
          const selected = photos[Number(photo)]
          const bytes = Uint8Array.from(atob(selected.data), c => c.charCodeAt(0))
          const body = new FormData()
          body.set('photo', new Blob([bytes], { type: selected.mime }), selected.mime === 'image/png' ? 'receta.png' : 'receta.jpg')
          const uploaded = await api.post(`/fichas/upload-photo/${data.id}`, body)
          if (!uploaded.data?.success) throw new Error('Sin confirmación de foto')
        } catch { photoError = 'La ficha ya está guardada, pero no se pudo confirmar la foto. Puedes añadirla desde Fichas Técnicas sin duplicar la ficha.' }
      }
      setDecision(null)
      setStatus({ error: photoError, saved: `${type === 'base' ? 'Receta base' : 'Ficha técnica'} guardada (#${data.id}).` })
    } catch (e) {
      throw e
    }
  }
  return <form className="card space-y-4" onSubmit={save} aria-label={`Receta ${index + 1}`}>
    <h2 className="text-lg font-bold">{index + 1}. {original.nombre_receta || 'Receta sin nombre'}</h2>
    <fieldset disabled={Boolean(decision) || !canBase || status.busy || Boolean(status.saved) || status.unknown} className="space-y-4">
      <div className="grid gap-3 sm:grid-cols-3">
        <label>Nombre<input className="input-field" value={draft.nombre_receta} onChange={e => field('nombre_receta',e.target.value)} required maxLength={150} /></label>
        <div className="space-y-1"><label>Rendimiento<input className="input-field" value={draft.rendimiento} onChange={e => field('rendimiento',e.target.value)} maxLength={120} disabled={omitYield} /></label><OmitLine checked={omitYield} onChange={setOmitYield} label="No guardar el rendimiento" /></div>
        <label>Porciones<input className="input-field" value={draft.porciones} onChange={e => field('porciones',e.target.value)} inputMode="numeric" required /></label>
      </div>
      <p className="text-sm text-gray-600">El nombre y las porciones son necesarios para guardar en Symbio.</p>
      <h3 className="font-semibold">Ingredientes</h3>
      {draft.ingredientes.map((item,i) => <div className="space-y-2 rounded-lg border p-3" key={i}>
        <div className="grid gap-2 sm:grid-cols-3">
          <label>Ingrediente {i+1}<input className="input-field" value={item.nombre} onChange={e => ingredient(i,'nombre',e.target.value)} disabled={item.omit} required maxLength={160} /></label>
          <label>Cantidad<input className="input-field" value={item.cantidad} onChange={e => ingredient(i,'cantidad',e.target.value)} inputMode="decimal" disabled={item.omit} required maxLength={20} /></label>
          <label>Unidad<input className="input-field" value={item.unidad} onChange={e => ingredient(i,'unidad',e.target.value)} disabled={item.omit} maxLength={20} /></label>
        </div>
        <OmitLine checked={item.omit} onChange={value => ingredient(i,'omit',value)} label={`No guardar el ingrediente ${i+1}`} />
      </div>)}
      {[['elaboracion', 'Elaboración', 'paso'], ['observaciones', 'Observaciones', 'observación']].map(([key, title, lineLabel]) => <div key={key} className="space-y-2">
        <h3 className="font-semibold">{title}</h3>
        {draft[key].length ? draft[key].map((line,i) => <div key={i} className="rounded-lg border p-3 space-y-2">
          <label className="block">{title} · {i+1}<textarea className="input-field" rows={2} value={line.text} disabled={line.omit} onChange={e => updateLine(key,i,'text',e.target.value)} /></label>
          <OmitLine checked={line.omit} onChange={value => updateLine(key,i,'omit',value)} label={`No guardar ${lineLabel} ${i+1}`} />
        </div>) : <p className="text-sm text-gray-600">No consta en el documento.</p>}
      </div>)}
      {canFicha && photos.length > 0 && <div className="space-y-2">
        <label>Foto del Word (solo para Ficha Técnica)<select className="input-field" value={photo} onChange={e => setPhoto(e.target.value)}><option value="">No adjuntar foto</option>{photos.map((_, i) => <option key={i} value={i}>Imagen {photos[i].sourceIndex + 1}{photos[i].near ? ' · en esta sección' : ''}</option>)}</select></label>
        {photo !== '' && <img className="max-h-48 rounded-lg object-contain" alt={`Vista previa de imagen ${Number(photo) + 1}`} src={`data:${photos[Number(photo)].mime};base64,${photos[Number(photo)].data}`} />}
      </div>}
      {canBase && <div className="flex flex-wrap gap-3">
        <button type="submit" value="base" className="btn-secondary">Guardar como Receta Base</button>
        {canFicha && <button type="submit" value="ficha" className="btn-primary">Guardar como Ficha Técnica</button>}
      </div>}
    </fieldset>
    {decision && !status.saved && !status.unknown && <ImportRecipeDecision key={decision.type} source="ai" type={decision.type} name={decision.recipe.nombre_receta} names={names} position={index}
      imported={decision.recipe.ingredientes.map(i=>({name:i.nombre,quantity:i.cantidad,unit:i.unidad}))} proposed={{ name: decision.recipe.nombre_receta, elaboration: decision.recipe.elaboracion, notes: decision.recipe.observaciones,
        [decision.type === 'base' ? 'ingredients_text' : 'composition']: decision.recipe.ingredientes.map(item => [item.cantidad, item.unidad, item.nombre].filter(Boolean).join(' ')).join('\n') }}
      onCreate={create} onCancel={() => setDecision(null)} onUpdated={data => { setDecision(null); setStatus({ saved: `Receta actualizada (#${data.id}).` }) }} />}
    {canBase ? <p className="text-sm text-gray-600">Los ingredientes se guardan como texto revisado, sin vincular productos ni calcular costes. Comprueba la receta con el original antes de guardar.</p> : <p className="text-sm">Vista de lectura: tu cuenta no tiene permiso de guardado.</p>}
    {status.busy && <p role="status">Guardando…</p>}
    {status.saved && <p role="status" className="text-green-800">{status.saved}</p>}
    {status.error && <p role="alert" className="error-msg">{status.error}</p>}
  </form>
}

export default function IntelligentImporterPage() {
  const user = useAuthStore(state => state.user)
  const [source, setSource] = useState('file')
  const [document, setDocument] = useState(null)
  const [text, setText] = useState('')
  const [confirmed, setConfirmed] = useState(false)
  const [busy, setBusy] = useState(false)
  const [error, setError] = useState('')
  const [sourceFeedback, setSourceFeedback] = useState({})
  const [word, setWord] = useState(null)
  const wordSelected = source === 'file' && /\.docx$/i.test(document?.name ?? '')
  const [recipes, setRecipes] = useState(null)
  const [quota, reloadQuota] = useImporterEntitlement()
  const interpretation = useRef(null)
  const inFlight = useRef(false)
  if (!quota) return <p role="status" className="card">Comprobando acceso al importador…</p>
  if (quota.error) return <div className="card" role="alert">No se pudo comprobar la cuota. <button className="btn-secondary" onClick={reloadQuota}>Reintentar</button></div>
  if (!quota.enabled) return <Navigate to="/cookinup-ai" replace />

  async function submit(event) {
    event.preventDefault()
    if (inFlight.current || !confirmed) return
    const section = event.nativeEvent.submitter?.dataset?.section
    setError('')
    if (!word) setRecipes(null)
    if (source !== 'camera' && document && document.size > 7 * 1024 * 1024) { setError('El archivo supera 7 MiB.'); return }
    if (source === 'text' && new TextEncoder().encode(text.trim()).length > 24000) { setError('El texto supera el límite. Divide el documento en bloques más pequeños.'); return }
    const body = new FormData()
    inFlight.current = true
    setBusy(true)
    try {
      if (!interpretation.current) interpretation.current = crypto.randomUUID()
      body.set('request_id', interpretation.current)
      if (wordSelected && !word) {
        body.set('document', document)
        body.set('confirm_external_processing', '1')
        const { data } = await api.post('/cookinup-ai/recipe-preview?mode=read-word', body)
        if (!data?.success || typeof data.text !== 'string' || !Array.isArray(data.photos)) throw new Error('No se pudo leer el Word.')
        interpretation.current = data.request_id
        setWord(data)
        return
      }
      if (word) {
        const editor = event.target.elements.wordBlock
        const block = section !== undefined ? word.sections[Number(section)].text : (editor.value.slice(editor.selectionStart, editor.selectionEnd).trim() || editor.value.trim())
        if (!block || new TextEncoder().encode(block).length > 8000) throw new Error('Selecciona en el cuadro un bloque de hasta 8.000 bytes, sin cortar una receta.')
        if (word.processed?.includes(block)) throw new Error('Ese bloque ya se procesó. Selecciona otro para evitar repetir recetas.')
        body.set('text', block)
        body.set('word_original', word.text)
        body.set('word_signature', word.signature)
        body.set('word_expires', String(word.expires))
      }
      else if (source === 'text') body.set('text', text)
      else body.set('document', source === 'camera' ? await prepareCameraImage(document) : document)
      body.set('confirm_external_processing', '1')
      const { data } = await api.post('/cookinup-ai/recipe-preview', body, { timeout: 150000 })
      if (!data?.success || !Array.isArray(data.recipes)) throw new Error('Respuesta de vista previa inválida')
      if (word) {
        const sectionIndex = section === undefined ? null : Number(section)
        setRecipes(prev => [...(prev ?? []), ...data.recipes.map(recipe => ({ recipe, sectionIndex }))])
        if (data.recipes.length) {
          setWord(prev => ({ ...prev, processed: [...(prev.processed ?? []), body.get('text')] }))
          if (section !== undefined) setSourceFeedback(prev => ({ ...prev, [section]: 'Procesada' }))
        }
        if (!data.recipes.length) setError('No se detectaron recetas en ese bloque; las anteriores siguen disponibles.')
      } else setRecipes(data.recipes.map(recipe => ({ recipe, sectionIndex: null })))
    } catch (e) {
      const timeout = e.code === 'ECONNABORTED' || e.code === 'ETIMEDOUT' || e.response?.status === 504
      const message = e.response?.data?.error || (e.response?.status === 413 ? 'El servidor rechazó el tamaño del archivo. Si es una foto, usa Capturar fotografía para enviarla comprimida.' : timeout ? 'Se agotó el tiempo de espera. Prueba con un bloque de recetas más pequeño.' : (!e.isAxiosError ? e.message : 'No se pudo obtener la vista previa. Comprueba el estado del servidor antes de volver a enviar.'))
      if (section !== undefined) setSourceFeedback(prev => ({ ...prev, [section]: message }))
      else setError(message)
    } finally {
      inFlight.current = false
      reloadQuota()
      setBusy(false)
    }
  }

  return <div className="mx-auto max-w-5xl space-y-6">
    <header>
      <Link to="/cookinup-ai" className="text-sm font-semibold text-symbio-red hover:underline">← Cookin’Up AI</Link>
      <h1 className="mt-2 text-2xl font-bold text-symbio-black">Importador Inteligente</h1>
      <p className="mt-1 text-gray-600">Piloto técnico · Revisa las recetas detectadas y guarda solo las que elijas.</p>
    </header>
    <section className="card text-sm" aria-label="Cuota de interpretaciones">
      <p><strong>{quota.month_used} de {quota.month_limit}</strong> interpretaciones mensuales usadas o en curso · {quota.month_remaining} disponibles · {quota.day_remaining} disponibles hoy.</p>
      <p>Renovación mensual: {quota.reset} (UTC).</p>
      {quota.warn && <p className="mt-2 font-semibold text-symbio-red">Has alcanzado al menos el 80 % del límite mensual o diario.</p>}
      {(!quota.month_remaining || !quota.day_remaining) && <p className="mt-2">Has alcanzado el límite de interpretaciones incluido en tu licencia. Contacta con el administrador para solicitar una ampliación.</p>}
    </section>
    <form className="card space-y-4" onSubmit={submit} aria-busy={busy}>
      <fieldset disabled={busy} className="space-y-4">
        <legend className="mb-3 font-semibold">Origen del documento</legend>
        <div className="flex flex-wrap gap-3">{sources.map(([value, label]) => <label key={value} className="flex items-center gap-2 rounded-lg border border-gray-200 px-3 py-2">
          <input type="radio" name="source" checked={source === value} onChange={() => { interpretation.current = null; setSource(value); setWord(null); setSourceFeedback({}); setDocument(null); setConfirmed(false); setRecipes(null); setError('') }} />{label}
        </label>)}</div>
        {source === 'text' ? <label className="block font-semibold">Texto de la receta
          <textarea className="input-field mt-1" rows={8} value={text} onChange={e => { interpretation.current = null; setText(e.target.value); setRecipes(null) }} required />
        </label> : <label className="block font-semibold">{source === 'camera' ? 'Foto de la receta' : 'Archivo de la receta'}
          <input key={source} type="file" accept={source === 'camera' ? 'image/jpeg,image/png' : '.pdf,.docx,.xlsx,.jpg,.jpeg,.png'} capture={source === 'camera' ? 'environment' : undefined} className="input-field mt-1" required onChange={e => { setWord(null); setSourceFeedback({}); interpretation.current = null; setDocument(e.target.files?.[0] ?? null); setRecipes(null) }} />
        </label>}
        <p className="text-sm text-gray-600">PDF de hasta cinco páginas, DOCX, XLSX de una sola hoja, JPG o PNG. Archivos: máximo 7 MiB, sujeto al límite de DEV. Las fotos de cámara se comprimen antes de enviarse. En Word puedes seleccionar y procesar bloques sin volver a subir el documento.</p>
        {word && <div className="space-y-2">
          {word.sections?.length > 0 && <section aria-label="Recetas detectadas en Word" className="space-y-2">
            <h2 className="font-semibold">Recetas detectadas en Word</h2>
            {word.sections.map((item,i) => <div key={i} className="rounded-lg border p-3">
              <div className="flex flex-wrap items-center justify-between gap-2"><span>{i + 1}. {item.title}</span><button type="submit" data-section={i} className="btn-secondary" disabled={!confirmed || word.processed?.includes(item.text)}>Procesar receta</button></div>
              {sourceFeedback[i] && <p role="status" className="mt-1 text-sm">{sourceFeedback[i]}</p>}
            </div>)}
          </section>}
          <label className="block font-semibold">Respaldo manual · Texto extraído del Word<textarea name="wordBlock" className="input-field mt-1" rows={12} defaultValue={word.text} /></label>
          <p className="text-sm text-gray-600">Selecciona en el cuadro una o varias recetas completas y pulsa «Procesar bloque». Si no seleccionas nada, se usa todo el texto del cuadro si cabe. Las recetas de los bloques anteriores se mantienen.</p>
          {word.photos.length > 0 && <p className="text-sm text-gray-600">Puedes previsualizar y elegir las imágenes recuperadas al guardar cada Ficha Técnica. No se asignan automáticamente.</p>}
        </div>}
        <label className="flex items-start gap-2 text-sm text-gray-700">
          <input type="checkbox" checked={confirmed} onChange={e => setConfirmed(e.target.checked)} required className="mt-1" />
          <span>Confirmo que puedo enviar este contenido para su tratamiento por Google Vision (PDF e imágenes) y OpenAI (texto). No incluiré datos personales ni información confidencial.</span>
        </label>
      </fieldset>
      <button type="submit" className="btn-primary" disabled={busy || !confirmed || (source === 'text' ? !text.trim() : !document)}>{wordSelected ? (word ? 'Procesar bloque' : 'Leer Word') : 'Procesar con IA'}</button>
      {busy && <p role="status" className="text-sm">Procesando el documento…</p>}
      {error && <p role="alert" className="error-msg">{error}</p>}
    </form>
    {recipes !== null && <section className="space-y-4" aria-label="Recetas detectadas">
      <p role="status" className="font-semibold">{recipes.length ? `Recetas detectadas: ${recipes.length}` : 'No se detectaron recetas en el documento.'}</p>
      {recipes.map(({ recipe, sectionIndex }, index) => {
        const photos = word?.photos ?? []
        const start = word?.sections?.[sectionIndex]?.line
        const end = word?.sections?.[sectionIndex + 1]?.line ?? Infinity
        const isNear = ({ line }) => start != null && Number.isInteger(line) && line >= start && line < end
        const ordered = photos.map((photo, i) => ({ ...photo, sourceIndex: i, near: isNear(photo) }))
        ordered.sort((a,b) => Number(b.near) - Number(a.near))
        return <RecipeEditor key={index} original={recipe} index={index} user={user} photos={ordered} names={recipes.map(item => item.recipe.nombre_receta)} />
      })}
    </section>}
  </div>
}
