import { useEffect, useState } from 'react'
import api from '../../utils/api'

const norm = text => String(text ?? '').toLowerCase().normalize('NFD').replace(/\p{M}/gu,'').trim()
const pairs = text => new Set(Array.from({length:Math.max(0,text.length-1)},(_,i)=>text.slice(i,i+2)))
function SearchReference({ catalog, initial, onPick }) {
  const [query,setQuery] = useState(initial || '')
  const [open,setOpen] = useState(false)
  const q = norm(query), a = pairs(q)
  const found = !open || !q ? [] : catalog.map(item=>{
    const n=norm(item.name), b=pairs(n), common=[...a].filter(x=>b.has(x)).length
    return {item,score:n===q?4:n.startsWith(q)?3:n.includes(q)?2:q.length>=3 && common>=2?2*common/(a.size+b.size):0}
  }).filter(x=>x.score>0).sort((x,y)=>y.score-x.score || x.item.name.localeCompare(y.item.name,'es')).slice(0,6)
  return <div><input type="search" aria-label="Buscar por nombre" className="input-field" placeholder="Buscar producto o subreceta…" value={query} onFocus={()=>setOpen(true)} onChange={e=>{setQuery(e.target.value);setOpen(true)}} onKeyDown={e=>{if(e.key==='Enter')e.preventDefault();if(e.key==='Escape')setOpen(false)}} />
    {open && q && <div className="rounded border bg-white">{found.length ? found.map(({item})=><button type="button" key={`${item.kind}:${item.id}`} className="block w-full text-left p-1" onClick={()=>{onPick(item);setQuery(item.name);setOpen(false)}}>{item.name} · {item.kind==='product'?'Producto':'Subreceta'} {item.unit && `· ${item.unit}`}</button>) : <p className="text-sm p-1">Sin sugerencias</p>}</div>}
  </div>
}

const blank = { op:'add', product_id:'', sub_recipe_id:'', quantity:'', unit:'', waste_percent:'0', sort_order:'0' }

export default function ImportRecipeStructure({ current, type, value, onChange, quote, imported = [], target }) {
  const [catalog,setCatalog] = useState([])
  const [catalogError,setCatalogError] = useState(false)
  useEffect(()=>{
    const controller = new AbortController()
    api.get(type==='base'?'/base-recipes/meta':'/fichas/meta',{signal:controller.signal}).then(({data})=>{
      if(!controller.signal.aborted) setCatalog([...(data.products || []).map(p=>({...p,kind:'product'})),...(data.sub_recipes || data.base_recipes || []).filter(p=>type!=='base'||String(p.id)!==String(target)).map(p=>({...p,unit:p.net_unit,kind:'base'}))])
    }).catch(()=>{if(!controller.signal.aborted)setCatalogError(true)})
    return ()=>controller.abort()
  },[target,type])
  const display = line => catalog.find(p=>p.kind===(line.product_id?'product':'base') && String(p.id)===String(line.product_id || line.sub_recipe_id))?.name
  const edits = value.lines || []
  const links = value.links || []
  const editLine = (index, patch) => onChange({ ...value, lines: edits.map((line, i) => i === index ? { ...line, ...patch } : line) })
  const add = line => onChange({ ...value, lines:[...edits,line] })
  const set = (field, raw) => {
    const next = { ...value }
    if (raw === '') delete next[field]; else next[field] = raw
    onChange(next)
  }
  const fields = { quantity:'Cantidad', waste_percent:'Merma (%)' }
  return <section className="rounded border p-3 space-y-3">
    <h3 className="font-semibold">Ingredientes y subrecetas</h3>
    <p>Busca por nombre y elige la sugerencia que corresponda. Solo se aplicarán las líneas que confirmes.</p>
    <div className="grid gap-2 sm:grid-cols-2">
      <label>Porciones actuales: {current.portions}<input className="input-field" type="number" min="1" value={value.portions ?? ''} onChange={e => set('portions',e.target.value)} placeholder="Conservar" /></label>
      {type === 'base' && <label>Rendimiento actual: {current.yield ?? '—'} {current.yield_unit}<input className="input-field" type="number" min="0.0001" step="0.0001" value={value.yield ?? ''} onChange={e => set('yield',e.target.value)} placeholder="Conservar" /></label>}
    </div>
    {catalogError && <p role="alert">No se pudo cargar el catálogo.</p>}
    {imported.map((row,index)=>edits.some(e=>e.importIndex===index) ? null : <div key={index} className="flex flex-wrap justify-between gap-2 rounded bg-yellow-50 p-2"><span>{row.name} · {row.quantity} {row.unit}</span><button type="button" className="btn-outline" onClick={()=>add({...blank,importIndex:index,seed:row.name,quantity:String(row.quantity ?? '').replace(',','.'),unit:row.unit || '',sort_order:Math.max(0,...current.lines.map(l=>Number(l.sort_order)||0),...edits.map(l=>Number(l.sort_order)||0))+1})}>Revisar ingrediente</button></div>)}
    {type !== 'base' && current.lines.map(line => <div className="flex gap-2 flex-wrap" key={line.id}>
      <span>{display(line) || (line.product_id ? 'Producto vinculado' : 'Subreceta o línea sin vincular')} · {line.quantity} {line.unit} · merma {line.waste_percent ?? 0}%</span>
      <button type="button" disabled={edits.some(e => String(e.id) === String(line.id))} className="btn-outline" onClick={() => add({ ...line, seed:display(line), product_id:line.product_id ?? '', sub_recipe_id:line.sub_recipe_id ?? '', op:'change' })}>Modificar</button>
      <button type="button" disabled={edits.some(e => String(e.id) === String(line.id))} className="btn-outline" onClick={() => add({ id:line.id, op:'remove' })}>Marcar para eliminar</button>
    </div>)}
    {edits.map((line,i) => <div className="rounded bg-yellow-50 p-2" key={`${line.importIndex ?? "fila"}:${i}`}>
      <p>{line.op === 'remove' ? `Se eliminará la línea #${line.id}` : line.op === 'add' ? 'Ingrediente importado · si ya está vinculado, se actualizará su línea' : `Se modificará la línea #${line.id}`}</p>
      {line.op !== 'remove' && <div className="grid gap-2 sm:grid-cols-[2fr_1fr_1fr_1fr]">
        <div><SearchReference catalog={catalog} initial={line.seed} onPick={item=>editLine(i,{product_id:item.kind==='product'?item.id:'',sub_recipe_id:item.kind==='base'?item.id:'',unit:line.unit || item.unit || '',seed:item.name})}/><span className="text-xs">{line.product_id || line.sub_recipe_id ? `Vinculado: ${display(line) || line.seed || 'referencia existente'}` : 'Sin vincular'}</span></div>
        {(line.importIndex != null || line.op === 'add') && <label className="sm:col-span-4">Sustituir una línea concreta (opcional)
          <select className="input-field" value={line.id ?? ''} onChange={e=>editLine(i,{id:e.target.value || undefined,op:e.target.value?'change':'add'})}>
            <option value="">Actualizar coincidencia única por catálogo o añadir si no existe</option>
            {current.lines.filter(item=>!edits.some((edit,j)=>j!==i && String(edit.id)===String(item.id))).map(item=><option key={item.id} value={item.id}>{display(item) || 'Referencia no visible'} · {item.quantity} {item.unit} · línea #{item.id}</option>)}
          </select>
        </label>}
        <label>Unidad<select className="input-field" value={line.unit ?? ''} onChange={e=>editLine(i,{unit:e.target.value})}>{[...new Set(['',line.unit,'Kg.','g','L.','ml','Unidad','Bote',...catalog.filter(p=>String(p.id)===String(line.product_id || line.sub_recipe_id) && p.kind===(line.product_id?'product':'base')).map(p=>p.unit)].filter(x=>x!=null))].map(unit=><option key={unit} value={unit}>{unit || 'Elegir'}</option>)}</select></label>{Object.entries(fields).map(([field,label]) => <label key={field}>{label}<input className="input-field" value={line[field] ?? ''} onChange={e => editLine(i,{[field]:e.target.value.replace(',','.')})} /></label>)}</div>}
      <button type="button" className="btn-outline" onClick={() => onChange({...value, lines:edits.filter((_,j) => i !== j)})}>Descartar este cambio</button>
    </div>)}
    <button type="button" className="btn-outline" onClick={() => add({...blank,sort_order:Math.max(0,...current.lines.map(l=>Number(l.sort_order)||0),...edits.map(l=>Number(l.sort_order)||0))+1})}>+ Añadir línea</button>{' '}
    {(edits.length || value.portions || value.yield) ? <button type="button" className="btn-outline" onClick={()=>onChange({})}>Conservar el escandallo actual</button> : null}
    {quote && <div role="status">
      <p>Coste anterior → propuesto: {quote.before.total} → {quote.after.total} €; por porción: {quote.before.portion} → {quote.after.portion} €.</p>
      {quote.pvp != null && <p>PVP calculado de la ficha: {quote.pvp} €.</p>}
      <p>Productos con registros de alérgenos revisados en el catálogo: {Object.keys(quote.allergens).join(', ') || 'ninguno'}.</p>
      <p>Revisa los alérgenos en Symbio antes de dar por conciliada la composición. La ausencia de un alérgeno en el catálogo no certifica su ausencia en el plato.</p>
      {quote.warnings?.length > 0 && <div className="rounded border border-amber-300 bg-amber-50 p-2"><strong>Avisos de la revisión</strong><ul className="list-disc pl-5">{quote.warnings.map(message => <li key={message}>{message}</li>)}</ul><p>El coste mostrado solo incluye los importes que se pudieron valorar.</p></div>}
      {quote.blocked.map(message => <p key={message}>{message}</p>)}
    </div>}
  </section>
}
