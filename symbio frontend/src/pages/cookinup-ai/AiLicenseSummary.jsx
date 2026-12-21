export function aiSnapshot(value) {
  try { return typeof value === 'string' ? JSON.parse(value) : value ?? null } catch { return null }
}
const money = x => new Intl.NumberFormat('es-ES',{style:'currency',currency:'EUR'}).format(Number(x))
export default function AiLicenseSummary({ ai, title = 'Cookin’Up AI Esencial', vat = null }) {
  if (!ai) return null
  return <section className="rounded-xl border border-symbio-beige-dark bg-symbio-beige p-4 text-symbio-black space-y-1">
    <h3 className="font-bold">{title}</h3>
    <p>{ai.tool} · {ai.mode==='test'?'Pruebas':'Comercial'} · {({active:'Activo',suspended:'Suspendido',cancelled:'Cancelado'})[ai.status]} {ai.effective?'· Vigente':'· No vigente'}</p>
    <p>{money(ai.monthly_price_eur)} de referencia · {money(ai.payable_monthly_eur)} de complemento al mes, sin IVA</p>
    {ai.tool === 'Importador Inteligente de Recetas y ProductSync' && <>
      <p>Bolsa compartida entre ambas herramientas.</p>
      {vat !== null && vat !== '' && Number.isFinite(Number(vat)) && <p>{money(Number(ai.monthly_price_eur) * (1 + Number(vat)/100))} de referencia · {money(Number(ai.payable_monthly_eur) * (1 + Number(vat)/100))} de complemento al mes, con IVA ({vat} %)</p>}
    </>}
    <p>{ai.monthly_limit} interpretaciones/mes · {ai.daily_limit}/día · {ai.concurrency_limit} simultáneas</p>
    <p>Vigencia: {ai.starts_on || 'No indicada'} → {ai.ends_on || 'Sin fecha de fin'}</p>
  </section>
}
