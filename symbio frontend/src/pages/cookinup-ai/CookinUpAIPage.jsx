import { useRef } from 'react'
import { Bot, ChefHat, ClipboardCheck, Mail, PackageSearch, ReceiptText, ScanText, ShoppingCart } from 'lucide-react'
import { Link } from 'react-router-dom'

import ContractRequestDialog from '../../components/shared/ContractRequestDialog'
const plan = 'Cookin’Up AI Esencial'
const quotas = 'Cuota compartida por cliente: 200 interpretaciones al mes, 30 al día y hasta 2 simultáneas. Las condiciones pueden variar según la licencia.'

const futureModules = [
  ['ASISTENTE SYMBIO', 'Consultas en lenguaje natural sobre recetas, fichas, productos, costes y documentación interna.', Bot],
  ['CHEF AI', 'Asistente gastronómico para desarrollo de recetas, escandallos, fichas técnicas y propuestas culinarias.', ChefHat],
  ['COST AI', 'Control inteligente de costes, márgenes y rentabilidad.', ReceiptText],
  ['APPCC AI', 'Detección de incidencias, validación documental y análisis preventivo APPCC.', ClipboardCheck],
  ['PRODUCCIÓN AI', 'Análisis de producciones, consumos y previsiones operativas.', PackageSearch],
  ['COMPRAS AI', 'Predicción de compras y recomendaciones de aprovisionamiento.', ShoppingCart],
]

export default function CookinUpAIPage({ showImporter = false, showProductSync = false, commercialState, retryAccess }) {
  const dialog = useRef(null)
  const canRequest = commercialState === 'available'
  const availableModules = [
    {
      title: 'Importador Inteligente de Recetas', icon: ScanText,
      description: 'Interpreta documentos de recetas y extrae sus ingredientes y cantidades para que puedas revisar y corregir la información antes de guardarla en SYMBIO.',
      access: showImporter, path: '/cookinup-ai/importador-inteligente', action: 'Abrir importador',
    },
    {
      title: 'ProductSync', icon: PackageSearch,
      description: 'Lee facturas, albaranes y otros documentos de proveedores para detectar productos y precios. Revisa cada línea y decide qué crear, actualizar u omitir antes de guardar. Te ayuda a mantener el catálogo y los costes de recetas al día sin cambiar automáticamente los PVP.',
      access: showProductSync, path: '/cookinup-ai/productsync', action: 'Abrir ProductSync',
    },
  ]

  return (
    <div className="space-y-6 animate-fade-in">
      <section className="card overflow-hidden p-0">
        <div className="grid gap-6 p-5 sm:p-7 lg:grid-cols-[minmax(0,1fr)_280px] lg:items-center">
          <div>
            <span className="badge-red mb-4">Inteligencia aplicada a la gastronomía</span>
            <h1 className="text-2xl font-bold text-symbio-black sm:text-3xl">COOKIN'UP AI</h1>
            <p className="mt-2 text-base font-semibold text-symbio-red sm:text-lg">La inteligencia gastronómica de Symbio.</p>
            {commercialState === 'active' && <p className="mt-4 text-base font-bold text-symbio-black">DISFRUTA DE LAS NUEVAS HERRAMIENTAS DE IA DE Cookin'Up</p>}
            {canRequest && <>
              <p className="mt-4 max-w-3xl text-sm leading-6 text-gray-600 sm:text-base">
                El Importador Inteligente de Recetas y ProductSync ya están disponibles para contratación juntos en {plan}.
              </p>
              <button type="button" className="btn-primary mt-4 w-full sm:w-auto" aria-haspopup="dialog" onClick={() => dialog.current?.showModal()}>
                <Mail size={18} aria-hidden="true" /> Solicitar información y presupuesto
              </button>
            </>}
            {commercialState === 'loading' && <p role="status" className="mt-4 text-sm text-gray-600">Comprobando tu acceso a Cookin'Up AI…</p>}
            {commercialState === 'error' && <div className="mt-4 space-y-2">
              <p role="alert" className="text-sm text-gray-600">No se pudo comprobar tu acceso a Cookin'Up AI.</p>
              <button type="button" className="btn-secondary" onClick={retryAccess}>Reintentar</button>
            </div>}
          </div>
          <div className="flex justify-center rounded-xl border border-symbio-beige-dark bg-symbio-beige p-5 lg:justify-end">
            <img src="/cookinup-ai-logo.png" alt="Cookin'Up AI, Powered by SYMBIO" className="h-auto w-full max-w-[220px] object-contain" />
          </div>
        </div>
      </section>
      {canRequest && <ContractRequestDialog
        dialog={dialog}
        subject={`Solicitud de contratación y presupuesto · ${plan}`}
        description={`${plan} incluye el Importador Inteligente de Recetas y ProductSync en una sola contratación.`}
        details={quotas}
        introduction={[
          `Quisiera recibir información de contratación y un presupuesto para ${plan}, que incluye el Importador Inteligente de Recetas y ProductSync.`,
          `He visto la referencia del plan: ${quotas} ¿Podéis confirmar qué cuotas, límites y condiciones se aplicarían a mi cuenta?`,
        ]}
      />}

      <section aria-labelledby="disponibles-heading">
        <h2 id="disponibles-heading" className="mb-4 text-xl font-bold text-symbio-black sm:text-2xl">{canRequest ? 'Disponibles para contratación' : 'Herramientas de Cookin’Up AI'}</h2>
        <div className="grid gap-4 sm:grid-cols-2">
          {availableModules.map(({ title, icon: Icon, description, access, path, action }) => (
            <article key={title} className="card flex h-full flex-col border border-gray-100">
              <div className="flex h-11 w-11 items-center justify-center rounded-xl bg-symbio-red text-white"><Icon size={21} aria-hidden="true" /></div>
              <h3 className="mt-4 text-base font-bold text-symbio-black">{title}</h3>
              <p className="mb-4 mt-2 text-sm leading-6 text-gray-600">{description}</p>
              {access && <Link className="btn-primary mt-auto self-start" to={path}>{action}</Link>}
            </article>
          ))}
        </div>
      </section>

      <section aria-labelledby="proximamente-heading">
        <div className="mb-4 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
          <div>
            <p className="text-xs font-bold uppercase tracking-[0.18em] text-symbio-red">Roadmap</p>
            <h2 id="proximamente-heading" className="mt-1 text-xl font-bold text-symbio-black sm:text-2xl">PRÓXIMAMENTE</h2>
            <p className="mt-1 text-sm text-gray-500">Funcionalidades previstas actualmente en desarrollo.</p>
          </div>
          <div className="flex flex-wrap gap-2" aria-label="Estados del roadmap">
            <span className="badge-red">Próximamente</span>
            <span className="badge-orange">En desarrollo</span>
            <span className="badge-gray">Roadmap</span>
          </div>
        </div>
        <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
          {futureModules.map(([title, description, Icon]) => (
            <article key={title} className="card flex h-full flex-col border border-gray-100">
              <div className="flex items-start justify-between gap-3">
                <div className="flex h-11 w-11 flex-shrink-0 items-center justify-center rounded-xl bg-symbio-red text-white"><Icon size={21} aria-hidden="true" /></div>
                <span className="badge-red">Próximamente</span>
              </div>
              <h3 className="mt-4 text-sm font-bold text-symbio-black">{title}</h3>
              <p className="mt-2 text-sm leading-6 text-gray-500">{description}</p>
            </article>
          ))}
        </div>
      </section>

      <section className="card border-l-4 border-symbio-red" aria-labelledby="vision-heading">
        <h2 id="vision-heading" className="text-lg font-bold text-symbio-black">Cookin'Up AI es la capa de inteligencia gastronómica de Symbio.</h2>
        <p className="mt-3 max-w-4xl text-sm leading-6 text-gray-600 sm:text-base">Su objetivo es reducir tareas administrativas, mejorar la calidad de los datos y agilizar el trabajo de los equipos de restauración.</p>
      </section>
    </div>
  )
}
