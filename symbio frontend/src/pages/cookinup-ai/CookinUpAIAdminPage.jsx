import {
  BadgeEuro,
  BarChart3,
  Building2,
  CalendarRange,
  CircleDollarSign,
  Coins,
  Database,
  Layers3,
  LockKeyhole,
  Network,
  Percent,
  ReceiptText,
  Scale,
  SplitSquareVertical,
} from 'lucide-react'

const controlAreas = [
  {
    title: 'Consumo por tenant',
    description: 'Control del consumo de Cookin’Up AI asociado a cada client_id, con periodos y trazabilidad de uso.',
    icon: Building2,
  },
  {
    title: 'Tokens de entrada y salida',
    description: 'Separación prevista de tokens de entrada, salida y caché para conocer el consumo real de cada servicio.',
    icon: SplitSquareVertical,
  },
  {
    title: 'Proveedor y modelo',
    description: 'Desglose futuro por proveedor, modelo de IA y funcionalidad de Symbio que origina cada operación.',
    icon: Network,
  },
  {
    title: 'Coste real',
    description: 'Registro del coste real en euros comunicado por el proveedor en el momento de cada operación.',
    icon: Coins,
  },
  {
    title: 'Precio por client_id',
    description: 'Configuración futura de una tarifa individual por tenant, con vigencia e histórico de cambios.',
    icon: BadgeEuro,
  },
  {
    title: 'Margen y rentabilidad',
    description: 'Cálculo de importe facturable, beneficio bruto y margen porcentual a partir del coste y la tarifa acordada.',
    icon: Percent,
  },
]

const pendingDecisions = [
  'Unidad de facturación: tokens consumidos, cuota mensual o modelo mixto.',
  'Tratamiento diferenciado de tokens de entrada, salida y caché.',
  'Proveedores y modelos de IA que se integrarán en Cookin’Up AI.',
  'Reglas de inclusión, límites, excesos y redondeos por tenant.',
  'Periodicidad de cierre, facturación y conservación del histórico.',
  'Definición definitiva del precio, impuestos y condiciones comerciales.',
]

export default function CookinUpAIAdminPage() {
  return (
    <div className="space-y-6 animate-fade-in">
      <section className="card overflow-hidden p-0">
        <div className="grid gap-6 p-5 sm:p-7 lg:grid-cols-[minmax(0,1fr)_260px] lg:items-center">
          <div>
            <div className="mb-4 flex flex-wrap gap-2">
              <span className="badge-red">Solo SuperAdmin</span>
              <span className="badge-orange">Planificación administrativa</span>
            </div>
            <h1 className="text-2xl font-bold text-symbio-black sm:text-3xl">ADMINISTRACIÓN COOKIN'UP AI</h1>
            <p className="mt-2 text-base font-semibold text-symbio-red sm:text-lg">Control económico y de consumo por client_id.</p>
            <p className="mt-4 max-w-3xl text-sm leading-6 text-gray-600 sm:text-base">
              Este panel será el centro de administración de Cookin’Up AI para supervisar el consumo de cada tenant, el coste real de los proveedores, el precio asignado y el margen de beneficio.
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

      <section className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4" aria-label="Resumen administrativo pendiente de implementación">
        <article className="card border border-gray-100">
          <Database size={19} className="text-symbio-red" aria-hidden="true" />
          <p className="mt-3 text-xs font-bold uppercase tracking-wide text-gray-500">Consumo registrado</p>
          <p className="mt-2 font-bold text-symbio-black">Pendiente de implementación</p>
          <p className="mt-1 text-xs leading-5 text-gray-500">No existe todavía un registro de consumo IA.</p>
        </article>
        <article className="card border border-gray-100">
          <CircleDollarSign size={19} className="text-symbio-red" aria-hidden="true" />
          <p className="mt-3 text-xs font-bold uppercase tracking-wide text-gray-500">Coste del proveedor</p>
          <p className="mt-2 font-bold text-symbio-black">Pendiente de implementación</p>
          <p className="mt-1 text-xs leading-5 text-gray-500">Sin datos de coste hasta integrar los proveedores.</p>
        </article>
        <article className="card border border-gray-100">
          <ReceiptText size={19} className="text-symbio-red" aria-hidden="true" />
          <p className="mt-3 text-xs font-bold uppercase tracking-wide text-gray-500">Precio de referencia</p>
          <p className="mt-2 text-xl font-bold text-symbio-black">≈ 30 € / tenant</p>
          <p className="mt-1 text-xs leading-5 text-gray-500">IVA incluido · referencia provisional, no contractual.</p>
        </article>
        <article className="card border border-gray-100">
          <Scale size={19} className="text-symbio-red" aria-hidden="true" />
          <p className="mt-3 text-xs font-bold uppercase tracking-wide text-gray-500">Margen de beneficio</p>
          <p className="mt-2 font-bold text-symbio-black">Pendiente de implementación</p>
          <p className="mt-1 text-xs leading-5 text-gray-500">Se calculará cuando existan coste y tarifa definitivos.</p>
        </article>
      </section>

      <section aria-labelledby="control-heading">
        <div className="mb-4">
          <p className="text-xs font-bold uppercase tracking-[0.18em] text-symbio-red">Arquitectura prevista</p>
          <h2 id="control-heading" className="mt-1 text-xl font-bold text-symbio-black">ÁREAS DE CONTROL</h2>
          <p className="mt-1 text-sm text-gray-500">Estructura preparada conceptualmente para la futura administración de consumo y rentabilidad.</p>
        </div>
        <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
          {controlAreas.map(({ title, description, icon: Icon }) => (
            <article key={title} className="card flex h-full flex-col border border-gray-100">
              <div className="flex h-11 w-11 items-center justify-center rounded-xl bg-symbio-red text-white">
                <Icon size={21} aria-hidden="true" />
              </div>
              <h3 className="mt-4 text-sm font-bold text-symbio-black">{title}</h3>
              <p className="mt-2 text-sm leading-6 text-gray-500">{description}</p>
              <span className="badge-gray mt-4 self-start">Pendiente de implementación</span>
            </article>
          ))}
        </div>
      </section>

      <section className="grid gap-4 lg:grid-cols-2">
        <article className="card border-l-4 border-symbio-red">
          <div className="flex items-center gap-2">
            <Layers3 size={19} className="text-symbio-red" aria-hidden="true" />
            <h2 className="text-lg font-bold text-symbio-black">Modelo de datos previsto</h2>
          </div>
          <ul className="mt-4 space-y-3 text-sm leading-6 text-gray-600">
            <li>• Registro inmutable de cada operación de inteligencia artificial.</li>
            <li>• Asociación obligatoria con el client_id responsable del consumo.</li>
            <li>• Proveedor, modelo, funcionalidad, tokens y fecha de cada uso.</li>
            <li>• Coste real guardado en euros en el momento de la operación.</li>
            <li>• Tarifa particular por tenant con fecha de vigencia e histórico.</li>
          </ul>
        </article>

        <article className="card border-l-4 border-symbio-tan">
          <div className="flex items-center gap-2">
            <BarChart3 size={19} className="text-symbio-red" aria-hidden="true" />
            <h2 className="text-lg font-bold text-symbio-black">Resumen mensual previsto</h2>
          </div>
          <ul className="mt-4 space-y-3 text-sm leading-6 text-gray-600">
            <li>• Tokens consumidos por tenant y funcionalidad.</li>
            <li>• Coste real agregado de los proveedores de IA.</li>
            <li>• Importe facturable según la tarifa asignada.</li>
            <li>• Beneficio bruto por client_id.</li>
            <li>• Margen porcentual y evolución entre periodos.</li>
          </ul>
        </article>
      </section>

      <section className="card" aria-labelledby="decisions-heading">
        <div className="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
          <div>
            <div className="flex items-center gap-2">
              <CalendarRange size={19} className="text-symbio-red" aria-hidden="true" />
              <h2 id="decisions-heading" className="text-lg font-bold text-symbio-black">Decisiones pendientes</h2>
            </div>
            <p className="mt-2 text-sm text-gray-500">Estas reglas se definirán antes de activar consumo, cobros o facturación.</p>
          </div>
          <span className="badge-orange self-start">En estudio</span>
        </div>
        <div className="mt-5 grid gap-3 sm:grid-cols-2">
          {pendingDecisions.map((decision) => (
            <div key={decision} className="rounded-xl border border-gray-100 bg-symbio-beige p-4 text-sm leading-6 text-gray-600">
              {decision}
            </div>
          ))}
        </div>
      </section>

      <section className="card border border-red-100 bg-red-50/50" aria-labelledby="security-heading">
        <div className="flex items-start gap-3">
          <LockKeyhole size={21} className="mt-0.5 flex-shrink-0 text-symbio-red" aria-hidden="true" />
          <div>
            <h2 id="security-heading" className="text-base font-bold text-symbio-black">Ámbito exclusivo de administración</h2>
            <p className="mt-2 text-sm leading-6 text-gray-600">
              El consumo, los costes, las tarifas y los márgenes serán información exclusiva del SuperAdmin. Los tenants conservarán su landing de Cookin’Up AI y no tendrán acceso a este panel económico.
            </p>
          </div>
        </div>
      </section>
    </div>
  )
}
