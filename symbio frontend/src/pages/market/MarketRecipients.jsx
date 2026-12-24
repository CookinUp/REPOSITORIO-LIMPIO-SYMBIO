import { useEffect, useState } from 'react'
import api from '../../utils/api'

export default function MarketRecipients({selected,onChange}) {
  const [query,setQuery]=useState(''),[offset,setOffset]=useState(0),[attempt,retry]=useState(0)
  const [data,setData]=useState({items:[],next:null}),[status,setStatus]=useState('loading')
  useEffect(()=>{
    const controller=new AbortController();setStatus('loading')
    const timer=setTimeout(()=>api.get('/market/recipients',{params:{q:query,offset},signal:controller.signal}).then(({data})=>{
      if(!controller.signal.aborted){setData(data);setStatus('ready')}
    }).catch(()=>{if(!controller.signal.aborted)setStatus('error')}),180)
    return ()=>{clearTimeout(timer);controller.abort()}
  },[query,offset,attempt])
  const has=id=>selected.some(x=>String(x.id)===String(id))
  const toggle=item=>onChange(has(item.id)?selected.filter(x=>String(x.id)!==String(item.id)):[...selected,item])
  return <fieldset className="rounded border p-3 space-y-2">
    <legend className="font-semibold">Destinatarios autorizados</legend>
    <label className="block">Buscar clientes participantes por nombre<input type="search" className="input-field" value={query} maxLength={100} onChange={e=>{setQuery(e.target.value);setOffset(0)}}/></label>
    {!!selected.length&&<ul aria-label="Destinatarios seleccionados" className="flex flex-wrap gap-2">{selected.map(item=><li key={item.id}><button type="button" className="btn-outline btn-sm" aria-label={`Quitar ${item.name}`} onClick={()=>toggle(item)}>{item.name} ×</button></li>)}</ul>}
    {status==='loading'&&<p role="status">Buscando clientes…</p>}
    {status==='error'&&<div role="alert" className="rounded bg-red-50 p-2 text-red-900">No se pudo cargar el listado. Tus selecciones se conservan. <button type="button" className="underline" onClick={()=>retry(n=>n+1)}>Reintentar</button></div>}
    {status==='ready'&&(!data.items.length?<p>No se encontraron clientes participantes.</p>:<ul className="max-h-56 overflow-auto divide-y">{data.items.map(item=><li key={item.id}><label className="flex items-center gap-2 py-2 break-words"><input type="checkbox" checked={has(item.id)} disabled={!has(item.id)&&selected.length>=100} onChange={()=>toggle(item)}/>{item.name}</label></li>)}</ul>)}
    {selected.length>=100&&<p>Has alcanzado el máximo de destinatarios. Quita uno para añadir otro.</p>}
    {status==='ready'&&<div className="flex gap-2">{offset>0&&<button type="button" className="btn-outline btn-sm" onClick={()=>setOffset(Math.max(0,offset-50))}>Anterior</button>}{data.next!==null&&<button type="button" className="btn-outline btn-sm" onClick={()=>setOffset(data.next)}>Siguiente</button>}</div>}
  </fieldset>
}
