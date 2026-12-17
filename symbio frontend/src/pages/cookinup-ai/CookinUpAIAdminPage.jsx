import UsageDashboard from './UsageDashboard'

export default function CookinUpAIAdminPage() {
  return (
    <div className="space-y-6 animate-fade-in">
      <section className="card overflow-hidden p-0">
        <div className="grid gap-6 p-5 sm:p-7 lg:grid-cols-[minmax(0,1fr)_260px] lg:items-center">
          <div>
            <div className="mb-4 flex flex-wrap gap-2">
              <span className="badge-red">Solo SuperAdmin</span>
              <span className="badge-gray">Solo lectura</span>
            </div>
            <h1 className="text-2xl font-bold text-symbio-black sm:text-3xl">ADMINISTRACIÓN COOKIN'UP AI</h1>
            <p className="mt-2 text-base font-semibold text-symbio-red sm:text-lg">Control de consumo, actividad y costes de inteligencia artificial.</p>
            <p className="mt-4 max-w-3xl text-sm leading-6 text-gray-600 sm:text-base">
              Consulta la actividad registrada sin modificar recetas, permisos ni facturación.
            </p>
          </div>
          <div className="flex justify-center rounded-xl border border-symbio-beige-dark bg-symbio-beige p-5 lg:justify-end">
            <img
              src="/cookinup-ai-logo.png"
              alt="Cookin'Up AI, Powered by SYMBIO"
              className="h-auto w-full max-w-[200px] object-contain"
            />
          </div>
        </div>
      </section>

      <UsageDashboard />
      <section className="card space-y-2" aria-labelledby="commercial-planning">
        <h2 id="commercial-planning" className="text-lg font-bold">Planificación comercial</h2>
        <span className="badge-gray">Pendiente · No implementada</span>
        <p className="text-sm text-gray-600">Tarifas por cliente, precios, margen comercial, facturación, contratos y pagos quedan fuera de esta fase. No se muestran importes comerciales ni estimaciones.</p>
      </section>
    </div>
  )
}
