import { useState } from 'react'

const contactEmail = 'admin@cookinup.es'

export default function ContractRequestDialog({ dialog, subject, introduction, description, details }) {
  const [draft, setDraft] = useState('')

  function openDraft(event) {
    event.preventDefault()
    const fields = new FormData(event.currentTarget)
    const name = fields.get('name').trim()
    const company = fields.get('company').trim()
    const email = fields.get('email').trim()
    const notes = fields.get('notes').trim()
    if (!name || !company) {
      const field = event.currentTarget.elements.namedItem(!name ? 'name' : 'company')
      field.value = ''
      field.reportValidity()
      return
    }
    const body = [
      'Hola, equipo de Cookin’Up:',
      '',
      ...introduction,
      '',
      `Nombre: ${name}`,
      `Empresa o establecimiento: ${company}`,
      `Correo de contacto: ${email}`,
    ]
    if (notes) body.push('', `Comentarios: ${notes}`)
    const href = `mailto:${contactEmail}?subject=${encodeURIComponent(subject)}&body=${encodeURIComponent(body.join('\r\n'))}`
    setDraft(href)
    window.location.href = href
  }

  return (
    <dialog ref={dialog} aria-labelledby="module-contract-heading" aria-describedby="module-contract-description"
      className="fixed inset-0 m-auto max-h-[90vh] w-11/12 max-w-lg overflow-y-auto rounded-xl border border-symbio-beige-dark bg-white p-0 text-symbio-black shadow-xl backdrop:bg-black/50">
      <div className="border-b border-symbio-beige-dark bg-symbio-beige p-4 sm:p-6">
        <h2 id="module-contract-heading" className="text-xl font-bold">Solicita información y presupuesto</h2>
        <p id="module-contract-description" className="mt-1 text-sm text-gray-700">{description}</p>
        {details && <p className="mt-2 text-sm text-gray-700">{details}</p>}
      </div>
      <form onSubmit={openDraft} onInput={() => { if (draft) setDraft('') }} className="space-y-3 p-4 sm:p-6">
        <label className="block"><span className="label">Nombre y apellidos</span><input className="input-field" name="name" autoComplete="name" required maxLength={100} /></label>
        <label className="block"><span className="label">Empresa o establecimiento</span><input className="input-field" name="company" autoComplete="organization" required maxLength={120} /></label>
        <label className="block"><span className="label">Correo de contacto</span><input className="input-field" name="email" type="email" autoComplete="email" required maxLength={254} /></label>
        <label className="block"><span className="label">Comentarios (opcional)</span><textarea className="input-field" name="notes" rows={3} maxLength={300} /></label>
        <p className="break-words text-sm text-gray-600">Abrirás un borrador para {contactEmail}. Revisa la solicitud y envíala desde tu aplicación de correo.</p>
        <div className="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
          <button type="button" className="btn-secondary" onClick={() => dialog.current?.close()}>Cerrar</button>
          <button type="submit" className="btn-primary">Abrir borrador de correo</button>
        </div>
        {draft && <p role="status" className="break-words text-sm text-gray-700">No se ha enviado ningún correo desde SYMBIO. Si el borrador no se abrió, <a href={draft} className="font-semibold text-symbio-red underline">inténtalo de nuevo</a> o escribe a {contactEmail}.</p>}
      </form>
    </dialog>
  )
}
