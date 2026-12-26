import { useEffect, useState } from 'react'
import toast from 'react-hot-toast'
import api from '../../utils/api'

const fields = { blocked: 'Bloquear Symbio Market para esta organización', library: 'Biblioteca', community: 'Comunidad', editorial: 'Permiso editorial' }

export function marketSnapshot(raw) {
  try {
    const value = JSON.parse(raw)
    if (typeof value?.library === 'boolean' && typeof value.community === 'boolean') return value
  } catch { /* Un documento sin instantánea no toma datos vigentes. */ }
  return null
}

export function MarketPreferences({ settings, editorial = false }) {
  if (!settings) return <p>No consta en este documento</p>
  return <ul className="space-y-1">
    <li>Biblioteca {settings.library ? 'habilitada' : 'deshabilitada'}</li>
    <li>Comunidad {settings.community ? 'habilitada' : 'deshabilitada'}</li>
    {editorial && <li>Permiso editorial {settings.editorial ? 'concedido' : 'no concedido'}</li>}
  </ul>
}

export default function MarketSettingsPanel(props) {
  return <MarketSettingsContent key={props.userId ? `u-${props.userId}` : `c-${props.clientId}`} {...props} />
}

function MarketSettingsContent({ clientId, userId, edit = false, showEditorial = true }) {
  const [data, setData] = useState(null)
  const [draft, setDraft] = useState(null)
  const [attempt, setAttempt] = useState(0)
  const [error, setError] = useState(false)
  const [saveError, setSaveError] = useState('')
  const [saving, setSaving] = useState(false)
  const [conflict, setConflict] = useState(false)
  const enabled = Boolean(userId || clientId)

  useEffect(() => {
    if (!enabled) return
    const controller = new AbortController()
    setError(false); setData(null); setSaveError(''); setConflict(false)
    api.get('/superadmin/market-settings', { params: userId ? { user_id: userId } : { client_id: clientId }, signal: controller.signal })
      .then(({ data: result }) => {
        if (controller.signal.aborted) return
        if (result.assigned !== false && !result.settings) return setError(true)
        setData(result); setDraft(result.settings ?? null)
      }).catch(() => { if (!controller.signal.aborted) setError(true) })
    return () => controller.abort()
  }, [enabled, userId, clientId, attempt])

  const save = async () => {
    setSaving(true); setSaveError('')
    try {
      const { data: result } = await api.put('/superadmin/market-settings', { ...draft, previous: data.settings }, { params: { client_id: clientId } })
      setData(result); setDraft(result.settings)
      toast.success('Configuración de Market guardada')
    } catch (e) {
      setSaveError(e.response?.data?.error || 'No se pudo guardar la configuración. Vuelve a intentarlo.')
      setConflict(e.response?.status === 409)
    } finally { setSaving(false) }
  }

  return <section className="rounded-lg border p-4 text-sm space-y-2" aria-label="Symbio Market">
    <h3 className="font-semibold">Symbio Market · Estado actual</h3>
    {!enabled ? <p>Selecciona un cliente.</p> : error ? <div role="alert"><p>No disponible</p><button type="button" className="btn-secondary btn-sm mt-2" onClick={() => setAttempt(n => n + 1)}>Reintentar</button></div>
      : !data ? <p role="status">Cargando Symbio Market…</p>
      : data.assigned === false ? <p>Usuario sin cliente asignado. No aplica.</p>
      : <>
        <p className="text-gray-500">Preferencias de la organización. Son las mismas para todas sus licencias.</p>
        {data.settings.blocked && <p className="rounded bg-amber-50 p-2 text-amber-900" role="status">Bloqueado por SuperAdmin. Las preferencias guardadas se conservan.</p>}
        <MarketPreferences settings={data.settings} editorial={showEditorial} />
        <p><strong>{userId ? 'Acceso del usuario' : 'Licencia y módulos'}:</strong> {data.settings.blocked ? 'Bloqueado' : data.access.available ? 'Disponible' : 'No disponible'}.
          {' '}{!data.access.eligible_user ? 'El usuario no puede participar.' : !data.access.active_license ? 'Sin licencia activa.' : data.access.modules.length ? `Módulos: ${data.access.modules.join(', ')}.` : 'Sin módulos compatibles.'}</p>
        <p className="text-gray-500">Los espacios dependen de las preferencias; publicar requiere el rol y los permisos correspondientes.</p>
        {edit && data.editable && draft && <fieldset className="border-t pt-2 space-y-2" disabled={saving}>
          <legend className="font-medium">Editar configuración de la organización</legend>
          {Object.entries(fields).map(([field, label]) => <label key={field} className="flex items-center gap-2">
            <input type="checkbox" checked={draft[field]} onChange={e => setDraft({ ...draft, [field]: e.target.checked })} /> {label}
          </label>)}
          <p className="text-gray-500">Solo SuperAdmin puede levantar el bloqueo. No se borran publicaciones ni copias importadas.</p>
          {saveError && <p role="alert" className="text-red-700">{saveError}</p>}
          {conflict ? <button type="button" className="btn-secondary btn-sm" onClick={() => setAttempt(n => n + 1)}>Recargar configuración</button>
            : <button type="button" className="btn-secondary btn-sm" disabled={Object.keys(fields).every(key => draft[key] === data.settings[key])} onClick={save}>{saving ? 'Guardando…' : 'Guardar configuración de Market'}</button>}
          <p className="text-gray-500">Este guardado es independiente del de la licencia.</p>
        </fieldset>}
        {edit && !data.editable && <p>La configuración no se puede editar para este cliente.</p>}
      </>}
  </section>
}
