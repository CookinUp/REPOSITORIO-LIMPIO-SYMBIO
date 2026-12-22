import { useRef } from 'react'
import { Mail } from 'lucide-react'
import ContractRequestDialog from './ContractRequestDialog'

export default function ModuleOverview({ title, icon: Icon, description, features, canRequest }) {
  const dialog = useRef(null)

  return (
    <div className="space-y-6 animate-fade-in">
      <section className="card">
        <div className="flex items-center gap-3">
          <span className="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-symbio-red text-white"><Icon size={22} aria-hidden="true" /></span>
          <h1 className="text-2xl font-bold text-symbio-black sm:text-3xl">{title}</h1>
        </div>
        <p className="mt-4 max-w-3xl text-sm leading-6 text-gray-600 sm:text-base">{description}</p>
        <p className="mt-2 text-sm text-gray-600">{canRequest ? 'Este módulo no está incluido en tu plan actual.' : 'Si te interesa este módulo, consulta con la persona que administra tu cuenta.'}</p>
        {canRequest && <button type="button" aria-haspopup="dialog" className="btn-primary mt-4 w-full sm:w-auto" onClick={() => dialog.current?.showModal()}>
          <Mail size={18} aria-hidden="true" /> Solicitar contratación
        </button>}
      </section>
      <section aria-labelledby="module-features-heading">
        <h2 id="module-features-heading" className="mb-4 text-xl font-bold text-symbio-black">Qué incluye</h2>
        <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
          {features.map(([label, text, FeatureIcon]) => (
            <article className="card" key={label}>
              <FeatureIcon size={22} className="text-symbio-red" aria-hidden="true" />
              <h3 className="mt-3 font-bold text-symbio-black">{label}</h3>
              <p className="mt-2 text-sm leading-6 text-gray-600">{text}</p>
            </article>
          ))}
        </div>
      </section>
      {canRequest && <ContractRequestDialog
        dialog={dialog}
        subject={`Solicitud de contratación y presupuesto · ${title} de SYMBIO`}
        description={`Consulta las condiciones de contratación y solicita un presupuesto para el módulo ${title} de SYMBIO.`}
        introduction={[
          `Quisiera recibir información y un presupuesto para contratar el módulo ${title} de SYMBIO.`,
          `Me interesa conocer cómo activar las funciones de ${features.map(([label]) => label.toLocaleLowerCase('es')).join('; ')}.`,
          '¿Podéis indicar qué requisitos y condiciones se aplicarían a mi cuenta?',
        ]}
      />}
    </div>
  )
}
