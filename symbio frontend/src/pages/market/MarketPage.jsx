import { useEffect, useState } from 'react'
import api from '../../utils/api'
import { Link } from 'react-router-dom'
import MarketRecipients from './MarketRecipients'

const labels = {base:'Receta base',ficha:'Ficha técnica',product:'Producto',supplier:'Proveedor'}
const initial = {type:'',source:'',audience:'',author:'',recipients:[],publication:''}
const call = async (action, data, params = {}) => (await (data === undefined ? api.get(`/market/${action}`,{params}) : api.post(`/market/${action}`,data))).data
const uuid = () => crypto.randomUUID()

const issueId = key => `market-incidencia-${key}`
function Issues({issues,stale}) {
  if (!issues?.length) return null
  return <section className="rounded border-2 border-red-300 bg-red-50 p-3 text-red-900" aria-label="Incidencias de importación">
    <h3 className="font-bold">Incidencias de importación ({issues.length})</h3>
    {stale&&<p>Estas incidencias corresponden a la última comprobación. Vuelve a validar para actualizarlas.</p>}
    <ul className="list-disc space-y-2 pl-5">{issues.map((i,j)=><li key={j}>
      <strong>{i.element}{i.line ? ` · Línea ${i.line}` : ''}:</strong> {i.severity==='valuation'&&<strong>Valoración pendiente. </strong>}{i.reason} {i.action}
      {i.key&&<button type="button" className="ml-2 underline font-semibold" onClick={()=>{const t=document.getElementById(`${issueId(i.key)}-control`) || document.getElementById(issueId(i.key));t?.focus({preventScroll:true});t?.scrollIntoView({block:'center'})}}>Ir a la incidencia</button>}
    </li>)}</ul>
  </section>
}
function Snapshot({graph,issues=[],choices={},onChoice}) {
  return <div className="space-y-3">{Object.entries(graph.nodes).map(([key,n])=><section id={issueId(key)} tabIndex={-1} className={`rounded border p-3 ${issues.some(x=>x.key===key)?'border-red-500 bg-red-50':''}`} key={key}>
    <h3 className="font-semibold">{n.fields.name} · {labels[n.type]}</h3>
    <dl className="text-sm break-words">{Object.entries(n.fields).filter(([k,v])=>k!=='name'&&v!==null&&v!=='').map(([k,v])=><div key={k}><dt className="inline font-medium">{({description:'Descripción',elaboration:'Elaboración',net_quantity:'Rendimiento',net_unit:'Unidad de rendimiento',portions:'Raciones',composition:'Ingredientes redactados',ingredients_text:'Ingredientes redactados',name_en:'Nombre alternativo',vajilla:'Vajilla',temp_service:'Temperatura de servicio',unit:'Unidad',format_quantity:'Cantidad del formato',format_unit:'Unidad del formato',conservation_code:'Conservación',country:'País',website:'Web',waste_percent:'Merma (%)',is_vegan:'Vegano',is_vegetarian:'Vegetariano',is_semi_processed:'Semielaborado'})[k]||k}: </dt><dd className="inline whitespace-pre-wrap">{String(v)}</dd></div>)}</dl>
    {n.classification&&<p>{n.classification.family_id&&`Familia: ${n.classification.family_id} `}{n.classification.partida_id&&`Partida: ${n.classification.partida_id}`}</p>}
    {n.supplier&&<p>Proveedor: {n.supplier}</p>}
    {!!n.lines.length&&<ol className="list-decimal pl-5">{n.lines.map((l,j)=><li id={issueId(`${key}:${j}`)} tabIndex={-1} key={j} className={issues.some(x=>x.key===`${key}:${j}`)?'rounded border border-red-400 bg-red-50 p-1 text-red-900':''}>{onChoice?<label><input type="checkbox" checked={choices[`omit:${key}:${j}`]!==true} onChange={e=>onChoice(`omit:${key}:${j}`,!e.target.checked)}/> Importar {l.name} — {l.quantity} {l.unit}</label>:<>{l.name} — {l.quantity} {l.unit}</>}{issues.some(x=>x.key===`${key}:${j}`)&&<strong> · Revisar</strong>}</li>)}</ol>}
    {!!n.links.length&&<p>Vínculos documentales: {n.links.map(k=>graph.nodes[k]?.fields.name).join(', ')}</p>}
    {n.mise.map((m,j)=><p key={j} className="text-sm">{[m.tipo,m.elaboration,m.conservation,m.observations].filter(Boolean).join(' · ')}</p>)}
  </section>)}</div>
}

export default function MarketPage(){
  const [space,setSpace]=useState('official'),[query,setQuery]=useState(''),[type,setType]=useState('')
  const [catalog,setCatalog]=useState({items:[],types:[]}),[cursor,setCursor]=useState(0),[refresh,setRefresh]=useState(0)
  const [form,setForm]=useState(initial),[sourceQuery,setSourceQuery]=useState(''),[sources,setSources]=useState([]),[review,setReview]=useState(null),[approved,setApproved]=useState(false)
  const [drafts,setDrafts]=useState([]),[managed,setManaged]=useState([]),[selected,setSelected]=useState(null),[choices,setChoices]=useState({}),[plan,setPlan]=useState(null),[confirmed,setConfirmed]=useState(false)
  const [lookup,setLookup]=useState({}),[busy,setBusy]=useState(false),[loading,setLoading]=useState(true),[error,setError]=useState(''),[notice,setNotice]=useState('')
  const [unavailable,setUnavailable]=useState('')
  const captureUnavailable=e=>{const code=e.response?.data?.code;if (['MARKET_SUPERADMIN_BLOCKED','MARKET_DEMO','MARKET_NOT_AVAILABLE'].includes(code)){setUnavailable(code);return true}return false}
  const errorText=e=>e.response?.data?.error||(e.message?.startsWith('La publicación')?e.message:null)||'No se pudo completar la operación. Inténtalo de nuevo.'
  useEffect(()=>{let valid=true;setLoading(true);call('catalog',undefined,{space,q:query,type,after:cursor}).then(d=>{if(valid){setCatalog(d);if(space==='official'&&d.library===false&&d.community){setSpace('community');setCursor(0)}}}).catch(e=>{if(valid&&!captureUnavailable(e)){setCatalog(old=>({...old,items:[],next:null}));setError(errorText(e))}}).finally(()=>{if(valid)setLoading(false)});return()=>{valid=false}},[space,query,type,cursor,refresh])
  useEffect(()=>{if(!catalog.admin)return;let valid=true;call('drafts').then(d=>{if(valid)setDrafts(d.items)}).catch(e=>{if(valid&&!captureUnavailable(e))setError(errorText(e))});if(catalog.editor)call('official-managed').then(d=>{if(valid)setManaged(d.items)}).catch(e=>{if(valid&&!captureUnavailable(e))setError(errorText(e))});return()=>{valid=false}},[catalog.admin,catalog.editor,refresh])
  const run=async fn=>{if(busy)return;setBusy(true);setError('');setNotice('');try{await fn()}catch(e){if(!captureUnavailable(e))setError(errorText(e))}finally{setBusy(false)}}
  const update=(k,v)=>{setForm(f=>({...f,[k]:v,...(k==='type'?{source:''}:{})}));setReview(null);setApproved(false);if(k==='type')setSources([])}
  const publication=()=>({...form,source:Number(form.source),recipients:form.recipients.map(r=>Number(r.id))})
  const open=(id,draft)=>run(async()=>{const d=await call('preview',undefined,{id}); const version=Number(draft?.version??d.item.current_version);if(version!==Number(d.item.current_version))throw new Error('La publicación ha cambiado de versión. Abre la versión actual para iniciar una nueva revisión.');setSelected({...d,version,request:draft?.request_key||uuid()});setPlan(null);setLookup({});setChoices({});setConfirmed(false);if(draft){const result=await call('plan',{id,version,request:draft.request_key});setPlan(result);setChoices(result.choices||{})}})
  const body=()=>({id:selected.item.id,version:selected.version,request:selected.request,choices,confirm:confirmed})
  const resolve=(id,value)=>{setChoices(old=>({...old,[id]:value}));setConfirmed(false);setPlan(old=>({...old,stale:true}))}
  const check=()=>run(async()=>{const d=await call('plan',body());setPlan(d);setConfirmed(false)})
  const [catalogCopy,setCatalogCopy]=useState(null)
  const save=(saveDraft=false)=>run(async()=>{
    setCatalogCopy(null)
    const d=await call('import',{...body(),saveDraft});setPlan(d)
    if(d.state==='blocked'){setConfirmed(false);setError('No se ha añadido nada al catálogo. Corrige las incidencias marcadas o guarda como borrador.');return}
    setRefresh(n=>n+1)
    if(d.state==='draft'){setNotice('Borrador guardado. Todavía no se ha añadido al catálogo.');return}
    if(d.state!=='imported'||!d.result?.id)throw new Error('Respuesta inesperada')
    const path={base:'base-recipes',ficha:'fichas-tecnicas',product:'products',supplier:'suppliers'}[d.result.type]
    if(path)setCatalogCopy(`/dashboard/${path}${d.result.type==='supplier'?'':`?openId=${encodeURIComponent(d.result.id)}`}`)
    setNotice(`Guardado en tu catálogo: ${selected.item.title} (#${d.result.id}).${d.result.valuationPending?' Las líneas sin conversión o precio fiable se guardaron sin coste definitivo.':''}`);setSelected(null)
  })
  if (unavailable) return <section className="card space-y-3">
    <h1 className="text-2xl font-bold">Symbio Market</h1>
    <div role="status">{unavailable === 'MARKET_SUPERADMIN_BLOCKED'
      ? <p>Symbio Market está bloqueado para tu organización. Contacta con <a className="underline" href="mailto:admin@cookinup.es">admin@cookinup.es</a> para solicitar la reactivación.</p>
      : <p>{unavailable === 'MARKET_DEMO' ? 'Symbio Market no está incluido en la licencia Demo.' : 'Symbio Market requiere una licencia activa y módulos compatibles.'}</p>}</div>
  </section>
  const card=p=><article className="card space-y-1" key={p.id}><h3 className="font-semibold break-words">{p.title}</h3><p className="text-sm">{labels[p.kind]} · {p.author_label} · Versión {p.current_version} · {p.status==='withdrawn'?'Retirada':'Publicada'}</p><div className="flex flex-wrap gap-2">{p.status!=='withdrawn'&&<button onClick={()=>open(p.id)} disabled={busy} className="btn-outline btn-sm">Previsualizar</button>}{(catalog.canWithdraw&&Number(p.owned)===1)&&p.status!=='withdrawn'&&<button disabled={busy} onClick={()=>{if(window.confirm('¿Retirar esta publicación? Las copias ya importadas se conservarán.'))run(async()=>{await call('withdraw',{id:p.id});setRefresh(x=>x+1);setNotice('Publicación retirada.')})}} className="btn-outline btn-sm">Retirar</button>}</div></article>
  return <main className="space-y-4" aria-busy={busy}>
    <header className="rounded-2xl border border-red-100 bg-gradient-to-br from-red-50 to-white p-5 sm:p-8">
      <div className="flex flex-col items-start gap-4 sm:flex-row sm:items-center sm:gap-6">
        <img src="/symbio-market.webp" alt="" width="96" height="96" className="h-20 w-20 shrink-0 object-contain sm:h-24 sm:w-24" />
        <div className="max-w-2xl space-y-2">
          <h1 className="text-2xl font-bold sm:text-3xl">Symbio Market</h1>
          <p className="text-base font-semibold text-symbio-red">Un espacio de colaboración entre chefs y restaurantes</p>
          <p className="text-sm leading-relaxed text-gray-700 sm:text-base">Comparte recetas base, fichas técnicas, productos y proveedores con otros equipos de cocina. Explora la Biblioteca Cookin’Up y la Comunidad Symbio e importa copias para adaptarlas a la forma de trabajar de tu restaurante.</p>
          <p className="text-sm text-gray-700">Tu catálogo sigue siendo privado: tú decides qué compartir y con quién.</p>
        </div>
      </div>
    </header>
    {(error||notice)&&<div className="sticky top-0 z-20 space-y-2">{error&&<div role="alert" className="rounded border-2 border-red-300 bg-red-50 p-3 text-red-900"><strong>No se pudo completar: </strong>{error} {selected&&!!plan?.issues?.length&&<button className="underline font-semibold" onClick={()=>{const t=document.getElementById('market-issues');t?.focus({preventScroll:true});t?.scrollIntoView({block:'center'})}}>Ver incidencias ({plan.issues.length})</button>} <button className="underline" onClick={()=>setError('')}>Descartar</button></div>}{notice&&<div role="status" className="rounded border border-green-300 bg-green-50 p-3 text-green-900"><strong>Operación completada. </strong>{notice} {catalogCopy&&<a className="underline font-semibold" href={catalogCopy}>Abrir catálogo</a>} <button className="underline" onClick={()=>{setNotice('');setCatalogCopy(null)}}>Descartar</button></div>}</div>}
    {catalog.canManagePreferences&&<Link to="/dashboard/profile#symbio-market" className="underline">Gestionar participación en Mi Perfil</Link>}
    <nav className="flex flex-wrap gap-2">{[...(catalog.library!==false?[['official','Biblioteca Cookin’Up']]:[]),...(catalog.community?[['community','Comunidad Symbio']]:[]),...(catalog.admin?[['mine','Mis publicaciones']]:[])].map(([key,label])=><button key={key} className="btn-outline btn-sm" aria-pressed={space===key} onClick={()=>{setSpace(key);setCursor(0)}}>{label}</button>)}</nav>
    <div className="grid gap-2 sm:grid-cols-2"><input className="input-field" aria-label="Buscar publicaciones" placeholder="Buscar publicaciones" maxLength={100} value={query} onChange={e=>{setQuery(e.target.value);setCursor(0)}}/><select className="input-field" aria-label="Tipo" value={type} onChange={e=>{setType(e.target.value);setCursor(0)}}><option value="">Todos los tipos</option>{catalog.types.map(k=><option key={k} value={k}>{labels[k]}</option>)}</select></div>
    {loading?<p role="status">Cargando catálogo…</p>:catalog.items.length?<div className="grid gap-3 sm:grid-cols-2">{catalog.items.map(card)}</div>:<p>{space==='official'&&catalog.library===false?'Biblioteca desactivada. Puedes habilitarla en Mi Perfil.':'No hay publicaciones disponibles para estos filtros.'}</p>}
    <div className="flex gap-2">{!!cursor&&<button className="btn-outline btn-sm" onClick={()=>setCursor(0)}>Volver al inicio</button>}{catalog.next&&<button className="btn-outline btn-sm" onClick={()=>setCursor(catalog.next)}>Siguiente página</button>}</div>
    {catalog.editor&&<details className="card"><summary>Gestión de la Biblioteca Cookin’Up</summary><div className="space-y-2">{managed.map(card)}</div></details>}
    {catalog.admin&&!!drafts.length&&<details className="card"><summary>Borradores de importación</summary>{drafts.map(d=><p key={d.id} className="p-2"><button disabled={busy||d.publication_status!=='published'} className="btn-outline btn-sm" onClick={()=>open(d.publication_id,d)}>Continuar</button> {d.title||'Publicación no disponible'} · Versión {d.version}</p>)}</details>}
    {catalog.admin&&(catalog.community||catalog.editor)&&<details className="card"><summary>Publicar contenido autorizado</summary><div className="space-y-2 pt-3">
      <div className="grid gap-2 sm:grid-cols-2"><label>Tipo<select className="input-field" value={form.type} onChange={e=>update('type',e.target.value)}><option value="">Elige el tipo</option>{catalog.types.map(k=><option key={k} value={k}>{labels[k]}</option>)}</select></label><label>Visibilidad<select className="input-field" value={form.audience} onChange={e=>update('audience',e.target.value)}><option value="">Elige destinatarios</option>{catalog.community&&<><option value="community">Comunidad habilitada</option><option value="restricted">Solo destinatarios indicados</option></>}{catalog.editor&&<option value="official">Biblioteca Cookin’Up</option>}</select></label></div>
      {form.audience&&form.audience!=='official'&&<label>Autoría comercial pública<input className="input-field" value={form.author} maxLength={120} onChange={e=>update('author',e.target.value)}/></label>}
      {form.audience==='restricted'&&<MarketRecipients selected={form.recipients} onChange={items=>update('recipients',items)} />}
      <label>ID de publicación para crear otra versión (opcional)<input className="input-field" inputMode="numeric" value={form.publication} onChange={e=>update('publication',e.target.value)}/></label>
      <label>Buscar en mi catálogo<input className="input-field" maxLength={100} value={sourceQuery} onChange={e=>setSourceQuery(e.target.value)}/></label><button disabled={!form.type||busy} className="btn-outline btn-sm" onClick={()=>run(async()=>{const d=await call('sources',undefined,{type:form.type,q:sourceQuery});setSources(d.items);update('source','')})}>Buscar origen</button>
      <select className="input-field" aria-label="Registro de origen" value={form.source} onChange={e=>update('source',e.target.value)}><option value="">Selecciona el registro</option>{sources.map(s=><option value={s.id} key={s.id}>{s.name}</option>)}</select>
      <button disabled={!form.source||!form.audience||busy} className="btn-outline" onClick={()=>run(async()=>{setApproved(false);setReview(await call('review',publication()))})}>Revisar copia antes de publicar</button>
      {review&&<><Snapshot graph={review.graph}/><label className="block"><input type="checkbox" checked={approved} onChange={e=>setApproved(e.target.checked)}/> Confirmo que he revisado toda la copia y no incluye datos personales, privados ni económicos.</label><button disabled={!approved||busy} className="btn-primary" onClick={()=>run(async()=>{const d=await call('publish',{...publication(),fingerprint:review.fingerprint,approved:true});setReview(null);setApproved(false);setRefresh(x=>x+1);setNotice(`Publicación #${d.id}, versión ${d.version}.`)})}>Publicar</button></>}
    </div></details>}
    {selected&&<section className="card space-y-3"><div className="flex justify-between gap-2"><h2 className="font-bold">{selected.item.title} · {selected.item.author_label} · Versión {selected.version}</h2><button disabled={busy} className="btn-outline btn-sm" onClick={()=>setSelected(null)}>Cerrar</button></div><div id="market-issues" tabIndex={-1}><Issues issues={plan?.issues} stale={plan?.stale}/></div>{catalog.admin&&<p>Desmarca las líneas de escandallo que no quieras copiar. El texto de ingredientes se conserva completo y podrás editar la copia después.</p>}<Snapshot graph={selected.graph} issues={plan?.issues} choices={choices} onChoice={catalog.admin&&!busy?resolve:undefined}/>
      {catalog.admin&&<div className="flex flex-wrap gap-2"><button disabled={busy} className="btn-outline" onClick={check}>Validar importación sin guardar</button>{!plan&&<button disabled={busy} className="btn-outline" onClick={()=>save(true)}>Guardar como borrador</button>}</div>}
      {plan&&<><div className="space-y-2" aria-live="polite">{plan.stale&&<p>Cambiaste las selecciones. El servidor comprobará los datos actuales al guardar en el catálogo.</p>}</div>
      {Object.entries(plan.requests||{}).map(([k,r])=><div className="rounded border p-2" key={k}><label>{r.element}{r.line?` · Línea ${r.line}`:''} · {r.name} {r.unit&&`(${r.unit})`}{r.kind==='base'&&<span className="block text-sm">{r.localName?`Ya existe: ${r.localName}. Se reutilizará sin duplicar.`:r.matches.length?'Hay recetas base locales con este nombre. Elige cuál reutilizar.':'No hay coincidencia exacta; puedes buscar una receta existente.'}</span>}{r.kind!=='base'&&r.localName&&<span className="block text-sm">Producto local: {r.localName} {r.catalogUnit&&`(${r.catalogUnit})`} · La cantidad y unidad de la receta no cambian.</span>}<select id={`${issueId(k)}-control`} aria-invalid={plan.issues?.some(i=>i.key===k||(!i.key&&i.element===r.element&&i.line===r.line))||undefined} className={`input-field ${plan.issues?.some(i=>i.key===k||(!i.key&&i.element===r.element&&i.line===r.line))?'border-amber-500 bg-amber-50':''}`} value={choices[k]??r.selected} onChange={e=>resolve(k,e.target.value)}>{r.kind==='base'&&<option value="" disabled>Elige cómo importar esta receta base</option>}<option value="0">{r.kind==='base'?'Crear copia nueva':'Sin vincular'}</option>{[...new Map([...(lookup[k]?.items||[]),...r.matches].map(x=>[String(x.id),x])).values()].map(x=><option key={x.id} value={x.id}>{x.name} (#{x.id})</option>)}{Number(choices[k]??r.selected)>0&&![...(lookup[k]?.items||[]),...r.matches].some(x=>Number(x.id)===Number(choices[k]??r.selected))&&<option value={choices[k]??r.selected}>Registro #{choices[k]??r.selected}</option>}</select></label><div className="flex gap-2"><input aria-label={`Buscar coincidencias para ${r.name}`} placeholder="Buscar en mi catálogo" maxLength={100} className="input-field" value={lookup[k]?.q||''} onChange={e=>{const q=e.target.value;setLookup(o=>({...o,[k]:{...o[k],q}}))}}/><button disabled={busy} className="btn-outline btn-sm" onClick={()=>run(async()=>{const d=await call('local',undefined,{type:r.kind,q:lookup[k]?.q||''});setLookup(o=>({...o,[k]:{...o[k],items:d.items}}))})}>Buscar</button></div>{r.kind==='product'&&<a className="underline text-sm" href="/dashboard/products" target="_blank" rel="noreferrer">Abrir mi catálogo para crear o editar</a>}</div>)}
      <label className="block"><input type="checkbox" checked={confirmed} onChange={e=>setConfirmed(e.target.checked)}/> Crear copias independientes sin sobrescribir registros existentes.</label>
      <div className="flex flex-wrap gap-2"><button className="btn-outline" disabled={busy} onClick={()=>save(true)}>Guardar como borrador</button>
      <button className="btn-primary" disabled={busy||!confirmed} onClick={()=>save()}>Guardar en mi catálogo</button></div>
      {!confirmed&&<p className="text-sm">Marca la confirmación para guardar en el catálogo. El borrador no la requiere.</p>}</>}
    </section>}
  </main>
}
