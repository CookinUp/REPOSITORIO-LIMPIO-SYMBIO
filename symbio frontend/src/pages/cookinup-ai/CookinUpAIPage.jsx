import {
  Bot,
  ChefHat,
  ClipboardCheck,
  PackageSearch,
  ReceiptText,
  ScanText,
  ShoppingCart,
} from 'lucide-react'

import { Link } from 'react-router-dom'

const futureModules = [
  {
    title: 'IMPORTADOR INTELIGENTE',
    description: 'Importación avanzada de recetas mediante OCR e inteligencia artificial para validar, estructurar y normalizar información gastronómica.',
    icon: ScanText,
    status: 'Próximamente',
  },
  {
    title: 'ASISTENTE SYMBIO',
    description: 'Consultas en lenguaje natural sobre recetas, fichas, productos, costes y documentación interna.',
    icon: Bot,
    status: 'Próximamente',
  },
  {
    title: 'CHEF AI',
    description: 'Asistente gastronómico para desarrollo de recetas, escandallos, fichas técnicas y propuestas culinarias.',
    icon: ChefHat,
    status: 'Próximamente',
  },
  {
    title: 'COST AI',
    description: 'Control inteligente de costes, márgenes y rentabilidad.',
    icon: ReceiptText,
    status: 'Próximamente',
  },
  {
    title: 'APPCC AI',
    description: 'Detección de incidencias, validación documental y análisis preventivo APPCC.',
    icon: ClipboardCheck,
    status: 'Próximamente',
  },
  {
    title: 'PRODUCCIÓN AI',
    description: 'Análisis de producciones, consumos y previsiones operativas.',
    icon: PackageSearch,
    status: 'Próximamente',
  },
  {
    title: 'COMPRAS AI',
    description: 'Predicción de compras y recomendaciones de aprovisionamiento.',
    icon: ShoppingCart,
    status: 'Próximamente',
  },
]

export default function CookinUpAIPage({ showImporter = false, showProductSync = false }) {
  return (
    <div className="space-y-6 animate-fade-in">
      <section className="card overflow-hidden p-0">
        <div className="grid gap-6 p-5 sm:p-7 lg:grid-cols-[minmax(0,1fr)_280px] lg:items-center">
          <div>
            <span className="badge-red mb-4">Inteligencia aplicada a la gastronomía</span>
            <h1 className="text-2xl font-bold text-symbio-black sm:text-3xl">COOKIN'UP AI</h1>
            <p className="mt-2 text-base font-semibold text-symbio-red sm:text-lg">La inteligencia gastronómica de Symbio.</p>
            <p className="mt-4 max-w-3xl text-sm leading-6 text-gray-600 sm:text-base">
              Cookin'Up AI será el nuevo ecosistema de inteligencia artificial diseñado para ayudar a restaurantes, chefs, consultores y equipos de gestión a trabajar de forma más rápida, precisa e inteligente.
            </p>
          </div>
          <div className="flex justify-center rounded-xl border border-symbio-beige-dark bg-symbio-beige p-5 lg:justify-end">
            <img
              src="/cookinup-ai-logo.png"
              alt="Cookin'Up AI, Powered by SYMBIO"
              className="h-auto w-full max-w-[220px] object-contain"
            />
          </div>
        </div>
      </section>

      {showImporter && <section className="card flex flex-wrap items-center justify-between gap-3" aria-labelledby="importer-pilot-heading">
        <div><h2 id="importer-pilot-heading" className="text-lg font-bold">Importador Inteligente</h2><p className="text-sm text-gray-600">Piloto técnico: revisa las recetas detectadas y guarda una a una las que elijas.</p></div>
        <Link className="btn-primary" to="/cookinup-ai/importador-inteligente">Abrir importador</Link>
      </section>}
      {showProductSync && <section className="card flex flex-wrap items-center justify-between gap-3" aria-labelledby="productsync-heading">
        <div><h2 id="productsync-heading" className="text-lg font-bold">ProductSync</h2><p className="text-sm text-gray-600">Analiza documentos de proveedores y revisa los cambios antes de guardar.</p></div>
        <Link className="btn-primary" to="/cookinup-ai/productsync">Abrir ProductSync</Link>
      </section>}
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
          {(showImporter ? futureModules.slice(1) : futureModules).map(({ title, description, icon: Icon, status }) => (
            <article key={title} className="card flex h-full flex-col border border-gray-100">
              <div className="flex items-start justify-between gap-3">
                <div className="flex h-11 w-11 flex-shrink-0 items-center justify-center rounded-xl bg-symbio-red text-white">
                  <Icon size={21} aria-hidden="true" />
                </div>
                <span className="badge-red">{status}</span>
              </div>
              <h3 className="mt-4 text-sm font-bold text-symbio-black">{title}</h3>
              <p className="mt-2 text-sm leading-6 text-gray-500">{description}</p>
            </article>
          ))}
        </div>
      </section>

      <section className="card border-l-4 border-symbio-red" aria-labelledby="vision-heading">
        <h2 id="vision-heading" className="text-lg font-bold text-symbio-black">
          Cookin'Up AI está concebido como la futura capa de inteligencia gastronómica de Symbio.
        </h2>
        <p className="mt-3 max-w-4xl text-sm leading-6 text-gray-600 sm:text-base">
          Su objetivo será reducir tareas administrativas, mejorar la calidad de los datos, agilizar procesos culinarios y proporcionar asistencia estratégica a equipos de restauración.
        </p>
      </section>
    </div>
  )
}
