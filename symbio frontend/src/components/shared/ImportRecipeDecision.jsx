import { useRef, useState } from 'react'
import api from '../../utils/api'
import ImportRecipeStructure from './ImportRecipeStructure'

const labels = { name: 'Nombre', description: 'Descripción', elaboration: 'Elaboración', notes: 'Observaciones', ingredients_text: 'Ingredientes (texto)', composition: 'Composición (texto)' }
const key = value => String(value ?? '').replace(/[\p{Z}\x09-\x0D\u0085]+/gu, ' ').trim().toLowerCase()

export function importedRecipes(data) {
  if (Array.isArray(data?.recipes) && data.recipes.length) return data.recipes
  if (Array.isArray(data?.recipe?.all_recipes) && data.recipe.all_recipes.length) {
    return [data.recipe, ...data.recipe.all_recipes.slice(1)]
  }
  return data?.recipe ? [data.recipe] : []
}

export default function ImportRecipeDecision({ source, type, name, names = [], position, proposed, imported, onCreate, onUpdated, onCancel }) {
  const operations = useRef(new Map())
  const [matches, setMatches] = useState(null)
  const [target, setTarget] = useState('')
  const [comparison, setComparison] = useState(null)
  const [structure, setStructure] = useState({})
  const [quote, setQuote] = useState(null)
  const payload = { ...structure, lines: (structure.lines || []).map(({op,id,product_id,sub_recipe_id,quantity,unit,waste_percent,sort_order}) => op === 'remove' ? {op,id} : {op,id,product_id:product_id || 0,sub_recipe_id:sub_recipe_id || 0,quantity,unit,waste_percent,sort_order}) }
  if (!payload.lines.length) delete payload.lines
  if (!payload.links?.length) delete payload.links
  const hasStructure = Object.keys(payload).length > 0
  const resetStructure = () => {setStructure({}); setQuote(null)}
  const [selected, setSelected] = useState({})
  const [alternative, setAlternative] = useState('')
  const [busy, setBusy] = useState(false)
  const [error, setError] = useState('')
  const [uncertain, setUncertain] = useState(false)
  const [retryName, setRetryName] = useState(null)
  const duplicateInDocument = names.some((candidate, index) => index !== position && key(candidate) && key(candidate) === key(name))
  const action = async (action, payload = {}) => {
    const form = new FormData()
    form.set('recipe_request', JSON.stringify({ source, type, name, action, ...payload }))
    return (await api.post('/import/recipe-matches', form)).data
  }
  const run = async fn => {
    if (busy) return
    setBusy(true); setError('')
    try { await fn() } catch (e) {
      if (e.response?.status === 409) setComparison(null)
      setError(e.response?.data?.error || e.message || 'No se pudo completar la operación.')
    } finally { setBusy(false) }
  }
  const create = async candidate => {
    if (!operations.current.has(candidate) && (key(candidate) !== key(name) || matches === null)) {
      const data = await action('matches', { name: candidate })
      if (data.matches.length) throw new Error('Ya existe una receta con ese nombre. Elige otro.')
    }
    if (!operations.current.has(candidate)) operations.current.set(candidate, crypto.randomUUID())
    try { await onCreate(candidate, operations.current.get(candidate)) } catch (e) {
      if (!e.response || e.response.status >= 500) { setUncertain(true); setRetryName(candidate) }
      throw e
    }
  }
  const lookup = async () => {
    const data = await action('matches')
    setMatches(data.matches); setComparison(null); resetStructure(); setTarget(''); setSelected({})
  }
  const fields = Object.entries(proposed).filter(([field, value]) => comparison && Object.hasOwn(comparison.current, field) && typeof value === 'string' && value.trim() && comparison.current[field] !== value)
  return <section className="rounded border p-3 space-y-3" aria-label="Decisión de importación">
    <p><strong>{name}</strong> · {type === 'base' ? 'Receta base' : 'Ficha técnica'}</p>
    {duplicateInDocument && <p role="status">El documento contiene otra receta con este nombre. Decide por separado para cada receta.</p>}
    <fieldset disabled={busy || uncertain} className="space-y-3">
      <div className="flex flex-wrap gap-2">
        <button type="button" className="btn-secondary" onClick={() => run(lookup)}>{matches === null ? 'Buscar coincidencias' : 'Volver a buscar'}</button>
        {matches?.length === 0 && <button type="button" className="btn-primary" onClick={() => run(async () => {
          const latest = await action('matches')
          if (latest.matches.length) { setMatches(latest.matches); throw new Error('Apareció una coincidencia. Revisa las opciones.') }
          await create(name)
        })}>Crear receta nueva</button>}
        <button type="button" className="btn-outline" onClick={onCancel}>Cancelar</button>
      </div>
      {matches?.length > 0 && <>
        <label>Receta existente<select className="input-field" value={target} onChange={e => { setTarget(e.target.value); setComparison(null); resetStructure(); setSelected({}) }}>
          <option value="">Selecciona un registro</option>
          {matches.map(row => <option key={row.id} value={row.id}>{row.name} · #{row.id}{row.restaurant_name ? ` · ${row.restaurant_name}` : ''}</option>)}
        </select></label>
        <button type="button" className="btn-secondary" disabled={!target} onClick={() => run(async () => { setSelected({}); setComparison(await action('compare', { id: target })) })}>Comparar receta existente</button>
        <div><label>Otro nombre<input className="input-field" value={alternative} maxLength={source === 'ai' ? 150 : 255} onChange={e => setAlternative(e.target.value)} /></label>
          <button type="button" className="btn-outline" disabled={!key(alternative) || key(alternative) === key(name)} onClick={() => run(() => create(alternative.trim()))}>Guardar con otro nombre</button></div>
      </>}
      {comparison && <>
        <p>Solo se modificarán los campos y las líneas que confirmes. Cambiar el texto de ingredientes no modifica el escandallo.</p>
        {!fields.length && <p>No hay campos de texto distintos que se puedan actualizar.</p>}
        {fields.map(([field, value]) => <div className="rounded border p-2" key={field}>
          <label><input type="checkbox" checked={Boolean(selected[field])} onChange={e => setSelected(prev => ({ ...prev, [field]: e.target.checked }))} /> Actualizar {labels[field]}</label>
          <div className="grid gap-2 sm:grid-cols-2"><div><strong>Actual</strong><p className="whitespace-pre-wrap break-words">{comparison.current[field] ?? '—'}</p></div><div><strong>Importado</strong><p className="whitespace-pre-wrap break-words">{value}</p></div></div>
        </div>)}
        <ImportRecipeStructure key={target} current={comparison} type={type} target={target} imported={imported} value={structure} quote={quote}
          onChange={next => {setStructure(next); setQuote(null)}} />
        <button type="button" className="btn-primary" disabled={hasStructure ? Boolean(quote?.blocked?.length) : !fields.some(([field]) => selected[field])} onClick={() => run(async () => {
          const changes = Object.fromEntries(fields.filter(([field]) => selected[field]))
          if (hasStructure && !quote) {
            setQuote(await action('preview-structure', {id:target,version:comparison.version,structure:payload}))
            return
          }
          try { onUpdated(await action('update', { id: target, version: comparison.version, changes, ...(hasStructure ? {structure:payload,quote:quote.quote} : {}) })) }
          catch (e) { if (!e.response || e.response.status >= 500) setUncertain(true); throw e }
        })}>{hasStructure && !quote ? 'Revisar cambios' : 'Confirmar actualización'}</button>
      </>}
    </fieldset>
    {busy && <p role="status">Comprobando…</p>}
    {error && <p role="alert">{error}</p>}
    {uncertain && <p role="alert">No se pudo confirmar el resultado. {retryName ? <button type="button" disabled={busy} className="btn-outline" onClick={() => run(() => create(retryName))}>Reintentar la misma alta</button> : 'Revisa el listado antes de reintentar.'}</p>}
  </section>
}
