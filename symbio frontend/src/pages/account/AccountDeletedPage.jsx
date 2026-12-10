import { Link } from 'react-router-dom'
import { CheckCircle } from 'lucide-react'

export default function AccountDeletedPage() {
  return (
    <div className="min-h-screen bg-symbio-beige flex items-center justify-center p-4">
      <div className="bg-white rounded-2xl shadow-symbio-lg max-w-xl w-full p-8 text-center">
        <CheckCircle size={56} className="mx-auto text-green-600 mb-5" />
        <h1 className="text-2xl font-bold text-symbio-black mb-4">Tu cuenta y todos tus datos han sido eliminados correctamente.</h1>
        <p className="text-gray-600 mb-3">Gracias por haber formado parte de Symbio.</p>
        <p className="text-gray-600 mb-7">Si decides volver en el futuro estaremos encantados de recibirte nuevamente.</p>
        <Link to="/register" className="btn-primary inline-flex">Volver a Symbio</Link>
      </div>
    </div>
  )
}
