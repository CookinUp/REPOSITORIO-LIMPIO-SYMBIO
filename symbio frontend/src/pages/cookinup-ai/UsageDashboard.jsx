import { useEffect, useState } from 'react'
import api from '../../utils/api'

const blank = { from: '', to: '', client_id: '', model: '', module: '', status: '', page: 1, sort: 'date', dir: 'desc' }
const unavailable = 'No disponible'
const pendingCost = 'Coste pendiente de verificar'
const eur = new Intl.NumberFormat('es-ES', {style:'currency', currency:'EUR', minimumFractionDigits:2, maximumFractionDigits:8})
const cost = (v) => v == null ? pendingCost : (Number(v) > 0 && Number(v) < 0.00000001 ? '< 0,00000001 €' : eur.format(Number(v)))
const coverage = row => row.cost_known == null ? '' : ` · ${n(row.cost_known)} de ${n(row.operations)} con estimación`
const categories = [['cost_tokens','Por tokens'],['cost_weighted','Ponderado'],['cost_previous','Anterior']]
const methods = { tokens:'Por tokens', ponderado:'Ponderado' }
function CostBreakdown({ row }) {
  if (row.cost_eur == null) return pendingCost
  return <>{cost(row.cost_eur)}{coverage(row)}{categories.map(([k,label])=>row[k] == null ? null : <span className="block text-xs" key={k}>{label}: {cost(row[k])}</span>)}</>
}
const fmt = new Intl.NumberFormat('es-ES')
const n = value => value == null ? unavailable : fmt.format(BigInt(value))
const stats = (row, key, coverage) => row[key] == null ? unavailable : `${n(row[key])}${Number(row[coverage]) < Number(row.operations) ? ` (${n(row[coverage])} de ${n(row.operations)} con dato)` : ''}`
const text = value => value == null || value === '' ? unavailable : value
export function quotaNotice(scopes) {
  return scopes.filter(([used, limit]) => limit > 0 && used * 5 >= limit * 4).map(([used, limit, scope]) => `${used >= limit ? '100 % · Límite alcanzado' : '80 % · Cerca del límite'} (${scope})`)
}

const fields = [['from','Fecha inicial','date'],['to','Fecha final','date'],['client_id','ID de cliente','text',10],['model','Modelo exacto','text',100],['module','Módulo exacto','text',48],['status','Estado exacto','text',24]]

function Table({ caption, headers, children }) {
  return <div className="table-container max-w-full" tabIndex={0} role="region" aria-label={caption}>
    <table className="table"><caption className="sr-only">{caption}</caption><thead><tr>{headers.map(h => <th key={h} scope="col">{h}</th>)}</tr></thead><tbody>{children}</tbody></table>
  </div>
}

function Group({ title, rows, more, provider }) {
  return <section className="card min-w-0 space-y-3">
    <h3 className="font-bold text-symbio-black">{title}</h3>
    {!rows.length ? <p>Sin operaciones registradas para estos filtros.</p> : <Table caption={title} headers={[title, 'Operaciones', 'Tokens totales', 'Coste']}>
      {rows.map(row => <tr key={row.label}><td className="break-words">{text(row.label)}{row.name ? ` · ${row.name}` : ''}{provider ? ` · ${provider}` : ''}</td><td>{n(row.operations)}</td><td>{stats(row,'total_tokens','total_known')}</td><td><CostBreakdown row={row} /></td></tr>)}
    </Table>}
    {more && <p className="text-sm text-gray-600">Se muestran los 20 con más operaciones. Usa los filtros para consultar otros resultados.</p>}
  </section>
}

export default function UsageDashboard() {
  const [draft, setDraft] = useState(blank)
  const [query, setQuery] = useState(blank)
  const [state, setState] = useState({ loading: true })
  useEffect(() => {
    const controller = new AbortController()
    setState({ loading: true })
    api.get('/superadmin/cookinup-ai-usage', { params: query, signal: controller.signal }).then(({ data }) => {
      if (!data?.success || !data.period || !Array.isArray(data.activity)) throw new Error('Respuesta inválida')
      if (!controller.signal.aborted) setState({ data })
    }).catch(error => {
      if (controller.signal.aborted) return
      const code = error.response?.status
      setState({ error: [401,403].includes(code) ? 'No tienes autorización para consultar el consumo de IA.' : code === 422 ? error.response.data.error : 'No se pudieron leer los datos. Comprueba la conexión o vuelve a intentarlo.' })
    })
    return () => controller.abort()
  }, [query])
  const { data, loading, error } = state
  return <section className="space-y-5" aria-label="Supervisión del consumo de IA">
    <div className="card space-y-3"><h2 className="text-xl font-bold">Consumo y actividad</h2>
      <p className="text-sm text-gray-600">Fuente: operaciones registradas por el servicio OpenAI de Cookin’Up AI. Fechas y horas en UTC. Los totales de tokens solo suman los valores registrados.</p>
      <p className="text-sm text-gray-600">Costes estimados en EUR según la tarifa estándar de OpenAI y el cambio del BCE registrado. No son facturas. Los totales y la media solo consideran operaciones con estimación; el histórico sin datos suficientes sigue pendiente. No se incluyen costes OCR.</p>
    </div>
    {data?.fx_stale && <p role="status" className="card">Cambio BCE no disponible o desactualizado. Las operaciones sin referencia válida se quedan pendientes.</p>}
    {data?.fx_date && <p className="text-sm text-gray-600">Última referencia BCE guardada: {data.fx_date}.</p>}
    {data && <div className="grid gap-4 sm:grid-cols-3">{[['all','Histórico total'],['month','Mes actual'],['today','Hoy']].map(([key,label]) => {
      const period=data.period[key]
      return <article key={key} className="card min-w-0"><h3 className="font-bold">{label}</h3><p className="text-xl font-bold text-symbio-red">{n(period.operations)} operaciones</p><dl className="mt-2 grid gap-1 text-sm">
        {[['Entrada','input_tokens','input_known'],['Salida','output_tokens','output_known'],['Totales','total_tokens','total_known']].map(([title,f,c])=><div key={f}><dt className="inline font-semibold">{title}: </dt><dd className="inline">{stats(period,f,c)}</dd></div>)}
        <div><dt className="inline font-semibold">Coste: </dt><dd className="inline"><CostBreakdown row={period} /></dd></div>
        <div><dt className="inline font-semibold">Media estimada por llamada: </dt><dd className="inline">{cost(period.avg_cost_eur)}</dd></div>
      </dl></article>
    })}</div>}
    <form className="card space-y-4" onSubmit={e => { e.preventDefault(); setQuery({ ...draft, page: 1 }) }}>
      <h2 className="text-lg font-bold">Filtros de análisis e historial</h2>
      <div className="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
        {fields.map(([key,label,type,maxLength]) => <label key={key} className="min-w-0 text-sm font-semibold">{label}<input className="input-field mt-1" type={type} maxLength={maxLength} inputMode={key==='client_id'?'numeric':undefined} value={draft[key]} onChange={e => setDraft({ ...draft, [key]: e.target.value })} /></label>)}
        <label className="text-sm font-semibold">Ordenar por<select className="input-field mt-1" value={draft.sort} onChange={e=>setDraft({...draft,sort:e.target.value})}>{[['date','Fecha'],['client','Cliente'],['model','Modelo'],['module','Módulo'],['status','Estado'],['tokens','Tokens totales']].map(([key,label])=><option key={key} value={key}>{label}</option>)}</select></label>
        <label className="text-sm font-semibold">Dirección<select className="input-field mt-1" value={draft.dir} onChange={e=>setDraft({...draft,dir:e.target.value})}><option value="desc">Descendente</option><option value="asc">Ascendente</option></select></label>
      </div>
      <div className="flex flex-wrap gap-2"><button className="btn-primary" type="submit">Aplicar filtros</button><button className="btn-secondary" type="button" onClick={()=>{setDraft(blank);setQuery({...blank})}}>Limpiar</button></div>
    </form>
    {loading && <p role="status" className="card">Cargando datos de consumo…</p>}
    {error && <div className="card"><p role="alert">{error}</p><button type="button" className="btn-secondary mt-3" onClick={()=>setQuery({...query})}>Volver a consultar</button></div>}
    {data && Array.isArray(data.quota_clients) && <section className="card min-w-0 space-y-3">
      <h2 className="text-lg font-bold">Cuotas del mes por cliente</h2>
      <p className="text-sm">Interpretaciones comerciales, no llamadas al proveedor. Esta vista usa solo el filtro de cliente. Para ampliar cuotas ve a Licencias → Editar licencia.</p>
      {data.quota_clients.length === 0 ? <p>No hay cuotas para este filtro.</p> : <Table caption="Cuotas por cliente" headers={['Cliente','Completadas','En curso','Mensual','Diario','Simultáneas','Restantes','Uso','Bloqueadas']}>
        {data.quota_clients.slice(0,20).map(r => { const used=Number(r.interpretations)+Number(r.reserved); const limit=Number(r.monthly_limit); const pct=limit>0?Math.round(100*used/limit):0; const level=quotaNotice([[used,limit,'mensual'],[Number(r.today_used),Number(r.daily_limit),'diaria'],[Number(r.reserved),Number(r.concurrency_limit),'simultánea']]); return <tr key={r.client_id}><td>#{r.client_id} · {text(r.company_name)}</td><td>{n(r.interpretations)}</td><td>{n(r.reserved)}</td><td>{n(r.monthly_limit)}</td><td>{n(r.today_used)} / {n(r.daily_limit)}</td><td>{n(r.concurrency_limit)}</td><td>{n(Math.max(0,limit-used))}</td><td>{pct}% mensual{level.length > 0 && <ul className="font-semibold text-red-800">{level.map(text => <li key={text}>{text}</li>)}</ul>}</td><td>{n(r.blocked)}</td></tr> })}
      </Table>}
      {data.quota_clients.length>20 && <p>Se muestran las 20 cuotas con mayor uso mensual; filtra por cliente para consultar las demás.</p>}
    </section>}
    {data && (Number(data.selection.operations) === 0 ? <p role="status" className="card">Sin operaciones registradas{Number(data.period.all.operations) > 0 ? ' para estos filtros' : ''}.</p> : <>
      <h2 className="text-lg font-bold">Análisis de las operaciones filtradas</h2>
      <div className="grid min-w-0 gap-3 xl:grid-cols-2"><Group title="Cliente" rows={data.groups.clients} more={data.more.clients} /><Group title="Modelo" rows={data.groups.models} more={data.more.models} provider={data.provider} /></div>
      <Group title="Módulo" rows={data.groups.modules} more={data.more.modules} />
      <section className="card min-w-0 space-y-3"><h3 className="font-bold">Evolución diaria</h3><p className="text-sm text-gray-600">Hasta 30 fechas con actividad, en orden descendente.</p><Table caption="Evolución diaria" headers={['Fecha (UTC)','Operaciones','Tokens totales']}>
        {data.trend.map(row=><tr key={row.day}><td>{row.day}</td><td>{n(row.operations)}</td><td>{stats(row,'total_tokens','total_known')}</td></tr>)}
      </Table></section>
      <section className="card min-w-0 space-y-3"><h2 className="text-lg font-bold">Historial de operaciones</h2><p>{n(data.selection.operations)} operaciones coinciden con los filtros.</p>
        <Table caption="Historial de operaciones" headers={['Fecha y hora (UTC)','Cliente','Usuario','Módulo','Acción','Proveedor','Modelo','Entrada','Salida','Totales','Coste estimado (EUR)','Estado']}>
          {data.activity.map(row=><tr key={row.id} className="whitespace-nowrap"><td>{row.created_at}</td><td>#{row.client_id}{row.company_name ? ` · ${row.company_name}`:''}</td><td>#{row.user_id} · {text([row.first_name,row.last_name].filter(Boolean).join(' '))}</td><td>{text(row.module)}</td><td>{text(row.action)}</td><td>{data.provider}</td><td>{text(row.model)}</td><td>{n(row.input_tokens)}</td><td>{n(row.output_tokens)}</td><td>{n(row.total_tokens)}</td><td><span title={row.cost_tariff ? `${row.cost_tariff} · BCE ${row.cost_fx_date}` : undefined}>{cost(row.cost_estimated_eur)}{row.cost_estimated_eur != null && <small className="block">{methods[row.cost_method] || 'Estimación anterior'}{row.cost_sample_count ? ` · ${row.cost_sample_count} operaciones de referencia` : ''}</small>}</span></td><td>{text(row.status)}</td></tr>)}
        </Table>
        <nav className="flex flex-wrap items-center gap-2" aria-label="Paginación del historial"><button className="btn-secondary disabled:opacity-50" disabled={data.page<=1} onClick={()=>setQuery({...query,page:data.page-1})}>Anterior</button><span>Página {data.page} de {data.pages}</span><button className="btn-secondary disabled:opacity-50" disabled={data.page>=data.pages} onClick={()=>setQuery({...query,page:data.page+1})}>Siguiente</button></nav>
      </section>
    </>)}
  </section>
}
