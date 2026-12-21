import { useEffect, useState } from 'react'
import api from '../../utils/api'

async function cameraCopy(file) {
  if (file.size > 24 * 1024 * 1024) throw new Error('La foto supera 24 MiB. Reduce el tamaño antes de elegirla.')
  const url = URL.createObjectURL(file)
  try {
    const image = new Image(); image.src = url
    await image.decode()
    const scale = Math.min(1, 2800 / Math.max(image.naturalWidth, image.naturalHeight))
    const canvas = document.createElement('canvas')
    canvas.width = Math.max(1, Math.round(image.naturalWidth * scale)); canvas.height = Math.max(1, Math.round(image.naturalHeight * scale))
    const ctx = canvas.getContext('2d', { alpha: false })
    if (!ctx) throw new Error('No se pudo preparar la foto. Usa un escaneo PDF.')
    ctx.fillStyle = '#fff'; ctx.fillRect(0, 0, canvas.width, canvas.height)
    ctx.drawImage(image, 0, 0, canvas.width, canvas.height)
    const blob = await new Promise(resolve => canvas.toBlob(resolve, 'image/jpeg', .82))
    if (!blob) throw new Error('No se pudo comprimir la foto. Usa un escaneo PDF.')
    return blob.size < file.size && blob.type === 'image/jpeg' ? new File([blob], 'copia-firmada.jpg', { type:'image/jpeg' }) : file
  } finally { URL.revokeObjectURL(url) }
}

export default function ContratoCopiaFirmada({ item, close }) {
  const [file,setFile]=useState(null), [preview,setPreview]=useState(null), [busy,setBusy]=useState(false), [message,setMessage]=useState('')
  const url=`/superadmin/contrato-firmado?id=${item.id}`
  const [availability,setAvailability]=useState({ state:'loading' })
  const [revision,refresh]=useState(0)
  useEffect(()=>{
    const ctrl=new AbortController()
    setAvailability({state:'loading'})
    api.get(url,{params:{view:'status'},signal:ctrl.signal}).then(({data})=>{
      if(ctrl.signal.aborted) return
      if(data?.success!==true || typeof data.available!=='boolean' || (data.available && !data.copy)) throw new Error('Respuesta inesperada')
      setAvailability({state:data.available?'ready':'empty',copy:data.copy})
    }).catch(e=>{
      if(!ctrl.signal.aborted) setAvailability({state:'error',message:e.response?.data?.error || 'No se pudo comprobar si hay una copia guardada.'})
    })
    return ()=>ctrl.abort()
  },[url,revision])
  const ready=availability.state==='ready'
  const empty=availability.state==='empty'
  const format=({'application/pdf':'PDF','image/jpeg':'JPG','image/png':'PNG'})[availability.copy?.mime]
  const uploaded=availability.copy?.uploaded_at?.match(/^(\d{4})-(\d{2})-(\d{2})/)
  function reloadStatus(){setAvailability({state:'loading'});refresh(x=>x+1)}
  async function select(f, camera) {
    setFile(null); setPreview(null); setMessage(''); if(!f)return
    setBusy(true)
    try { const result=camera?await cameraCopy(f):f; if(result.size>8*1024*1024)throw new Error('Usa un archivo de hasta 8 MiB.'); setFile(result); if(/^image\//.test(result.type)){const reader=new FileReader(); reader.onload=()=>setPreview(reader.result); reader.readAsDataURL(result)} }
    catch(e) { setMessage(e.message || 'No se pudo leer el documento.') } finally { setBusy(false) }
  }
  async function action(download) {
    if (busy || (download ? !ready : (!empty || !file))) return
    setBusy(true); setMessage('')
    try {
      if(download){const r=await api.get(url,{responseType:'blob'}); const object=URL.createObjectURL(r.data); const a=document.createElement('a'); a.href=object; a.download=/filename="([^"]+)"/.exec(r.headers['content-disposition']||'')?.[1]||'copia-firmada'; a.click(); setTimeout(()=>URL.revokeObjectURL(object),1000)}
      else {const body=new FormData(); body.append('document',file); await api.post(url,body); setFile(null); setPreview(null); setMessage('Copia guardada. No se modificó el contrato ni su estado.'); reloadStatus()}
    } catch(e){let data=e.response?.data; if(data instanceof Blob){try{data=JSON.parse(await data.text())}catch{data=null}}setMessage(data?.error || 'No se pudo completar la operación. Revisa el formato o vuelve a intentarlo.'); if(e.response?.status===409 || (download && e.response?.status===404)) reloadStatus()}
    finally {setBusy(false)}
  }
  return <div className="fixed inset-0 z-50 grid place-items-center overflow-y-auto bg-black/50 p-4"><section role="dialog" aria-modal="true" aria-labelledby="copia-firmada-titulo" className="card w-full max-w-lg space-y-3">
    <h2 id="copia-firmada-titulo" className="font-bold">Copia firmada · {item.numero}</h2>
    <div className={`rounded-xl border p-3 text-sm ${ready?'border-green-200 bg-green-50 text-green-800':'border-symbio-beige-dark bg-symbio-beige'}`} aria-live="polite">
      {availability.state==='loading' && <p role="status">Comprobando si hay una copia firmada…</p>}
      {ready && <><p className="font-semibold">Copia firmada disponible para descargar</p><p>{[format, Number.isFinite(availability.copy?.bytes)?`${Math.ceil(availability.copy.bytes/1024)} KiB`:null, uploaded?`Guardada el ${uploaded[3]}/${uploaded[2]}/${uploaded[1]}`:null].filter(Boolean).join(' · ')}</p><p>La copia existente no se puede sobrescribir.</p></>}
      {empty && <p className="font-semibold">Todavía no hay una copia firmada de este documento.</p>}
      {availability.state==='error' && <p role="alert">{availability.message} <button type="button" className="underline" onClick={reloadStatus}>Reintentar</button></p>}
    </div>
    {empty && <>
    <p className="text-sm">Usa un PDF escaneado para varias páginas. La foto de cámara se comprime; comprueba que se lean todas las firmas. Se conserva el PDF original sin reescribirlo.</p>
    <label className="block">Archivo del escáner o galería<input className="input-field" disabled={busy} type="file" accept=".pdf,.jpg,.jpeg,.png" onChange={e=>select(e.target.files[0],false)} /></label>
    <label className="block">Tomar foto de una página<input className="input-field" disabled={busy} type="file" accept="image/*" capture="environment" onChange={e=>select(e.target.files[0],true)} /></label>
    {file && <p className="text-sm">Archivo preparado: {file.name} · {Math.ceil(file.size/1024)} KiB</p>}
    {preview && <img className="max-h-64" src={preview} alt="Vista previa para comprobar la legibilidad de la copia" />}
    </>}
    {message && <p role="status" className="rounded border p-2">{message}</p>}
    <div className="flex flex-wrap gap-2">{empty && <button className="btn-primary" disabled={busy||!file} type="button" onClick={()=>action(false)}>Guardar copia</button>}{ready && <button type="button" className="btn-primary" disabled={busy} onClick={()=>action(true)}>Descargar copia firmada</button>}<button type="button" className="btn-outline" disabled={busy} onClick={close}>Cerrar</button></div>
  </section></div>
}
