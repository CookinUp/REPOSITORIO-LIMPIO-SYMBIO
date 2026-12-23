import { useEffect, useState } from 'react'
import { ExternalLink } from 'lucide-react'
import api from '../../utils/api'

export default function SupplierProductsTab({ supplierId, canReadProducts }) {
  const [result, setResult] = useState(null)
  const [error, setError] = useState(false)
  const [attempt, setAttempt] = useState(0)

  useEffect(() => {
    if (!supplierId || !canReadProducts) return
    const controller = new AbortController()
    api.get('/suppliers/products', { params: { id: supplierId }, signal: controller.signal }).then(({ data }) => {
      if (controller.signal.aborted) return
      if (!Array.isArray(data.products)) throw new Error('Respuesta no válida')
      setResult(data.products)
    }).catch(() => {
      if (!controller.signal.aborted) setError(true)
    })
    return () => controller.abort()
  }, [supplierId, canReadProducts, attempt])

  if (!supplierId) return <p className="text-sm text-gray-600">Guarda el proveedor antes de consultar sus productos.</p>
  if (!canReadProducts) return <p className="text-sm text-gray-600">Tu cuenta no tiene acceso al módulo de productos.</p>
  if (error) return <div className="space-y-3"><p role="alert" className="text-sm text-symbio-red">No se pudo cargar el listado de productos.</p><button type="button" className="btn-outline btn-sm" onClick={() => { setError(false); setAttempt(n => n + 1) }}>Reintentar</button></div>
  if (!result) return <p role="status" className="text-sm text-gray-600">Cargando productos…</p>
  if (!result.length) return <p className="text-sm text-gray-600">Este proveedor no tiene productos activos vinculados.</p>
  return (
    <section className="min-w-0 space-y-2 rounded-xl border p-4">
      <h3 className="text-sm font-semibold">Productos vinculados</h3>
      <p className="text-xs text-gray-600">Los enlaces se abren en una pestaña nueva.</p>
      <ul className="divide-y">
        {result.map(({ id, name }) => (
          <li key={id}><a href={`/dashboard/products?openId=${encodeURIComponent(id)}`} target="_blank" rel="noopener noreferrer"
            className="flex items-center justify-between gap-2 py-2 text-sm font-medium text-symbio-red hover:underline">
            <span className="min-w-0 break-words">{name}</span><ExternalLink size={14} className="shrink-0" aria-hidden="true" />
          </a></li>
        ))}
      </ul>
    </section>
  )
}
