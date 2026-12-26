import { useEffect, useState } from 'react'
import { Link, useLocation } from 'react-router-dom'
import api from '../../utils/api'

export default function MarketPreferences() {
  const { hash } = useLocation()
  const [value, setValue] = useState(null)
  const [busy, setBusy] = useState(false)
  const [error, setError] = useState('')
  const [saved, setSaved] = useState(false)
  const [reload, setReload] = useState(0)
  useEffect(() => {
    let active = true
    api.get('/market/preferences').then(({ data }) => { if (active) setValue(data) }).catch(e => {
      if (active) setError(e.response?.data?.error || 'No se pudieron cargar las preferencias. Pulsa Reintentar.')
    })
    return () => { active = false }
  }, [reload])
  useEffect(() => { if (hash === '#symbio-market') document.getElementById('symbio-market')?.scrollIntoView() }, [hash])
  async function submit(e) {
    e.preventDefault()
    if (busy || !value?.canEdit) return
    setBusy(true); setError(''); setSaved(false)
    try { const { data } = await api.post('/market/preferences', { library: value.library, community: value.community }); setValue(data); setSaved(true) }
    catch (e) {
      if (e.response?.data?.code === 'MARKET_SUPERADMIN_BLOCKED') { setValue({ state: 'blocked', canEdit: false }); return }
      setError(e.response?.data?.error || 'No se guardaron las preferencias. Tus selecciones siguen aquí; prueba de nuevo.') }
    finally { setBusy(false) }
  }
  return <section id="symbio-market" className="card space-y-3 scroll-mt-4">
    <h2 className="text-lg font-bold">Participación en Symbio Market</h2>
    {value?.state === 'blocked' ? <p className="rounded border border-amber-200 bg-amber-50 p-3" role="status">Symbio Market está bloqueado para tu organización. Contacta con <a className="underline" href="mailto:admin@cookinup.es">admin@cookinup.es</a> para solicitar la reactivación.</p>
      : value?.state === 'demo' ? <p role="status">Symbio Market no está incluido en la licencia Demo.</p>
      : ['inactive','no_modules'].includes(value?.state) ? <p role="status">Symbio Market requiere una licencia activa y módulos compatibles.</p>
      : <p>Symbio Market es gratuito. Estas opciones se aplican a toda tu organización. Activarlas no publica elementos de tu catálogo.</p>}
    {error && <p role="alert" className="rounded border-2 border-red-300 bg-red-50 p-3 text-red-900"><strong>Atención: </strong>{error}</p>}
    {saved && <p role="status" className="rounded border border-green-300 bg-green-50 p-3 text-green-900"><strong>Preferencias guardadas.</strong> Ya puedes volver a Symbio Market.</p>}
    {!value ? (error ? <button className="btn-outline" onClick={() => { setError(''); setReload(n => n + 1) }}>Reintentar</button> : <p role="status">Cargando preferencias…</p>) : (!value.state || value.state === 'available') && <form onSubmit={submit} className="space-y-3">
      <fieldset disabled={busy || !value.canEdit} className="space-y-3">
        <label className="block"><input type="checkbox" checked={value.library} onChange={e => { setSaved(false); setValue({ ...value, library: e.target.checked }) }} /> Usar la Biblioteca Cookin’Up</label>
        <label className="block"><input type="checkbox" checked={value.community} onChange={e => { setSaved(false); setValue({ ...value, community: e.target.checked }) }} /> Participar en la Comunidad Symbio</label>
      </fieldset>
      <p className="text-sm">En Comunidad puedes elegir el público general o destinatarios concretos al publicar cada elemento.</p>
      <p className="text-sm"><strong>Publicar en la Biblioteca oficial: </strong>{value.editor ? 'Permiso editorial concedido.' : 'Requiere autorización de Cookin’Up y no se activa desde el perfil.'}</p>
      <button type="submit" disabled={busy || !value.canEdit} className="btn-primary">{busy ? 'Guardando…' : 'Guardar participación'}</button>
    </form>}
    {value?.canEdit && <Link to="/dashboard/market" className="inline-block underline">Volver a Symbio Market</Link>}
  </section>
}
