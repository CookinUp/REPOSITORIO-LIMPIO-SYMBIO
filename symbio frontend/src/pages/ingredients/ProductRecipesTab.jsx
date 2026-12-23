import { useEffect, useState } from 'react'
import { ExternalLink } from 'lucide-react'
import api from '../../utils/api'

function RecipeList({ title, items, route, empty }) {
  return (
    <section className="min-w-0 rounded-xl border p-4">
      <h3 className="mb-2 text-sm font-semibold">{title}</h3>
      {items.length === 0 ? <p className="text-sm text-gray-500">{empty}</p> : (
        <ul className="divide-y">
          {items.map(({ id, name, direct }) => (
            <li key={id}>
              <a href={`${route}?openId=${encodeURIComponent(id)}`} target="_blank" rel="noopener noreferrer"
                className="flex items-center justify-between gap-2 py-2 text-sm font-medium text-symbio-red hover:underline">
                <span className="min-w-0 break-words">{name}
                  <span className="block text-xs font-normal text-gray-600">{direct ? 'Uso directo' : 'A través de una receta base'}</span>
                </span>
                <ExternalLink size={14} className="shrink-0" aria-hidden="true" />
              </a>
            </li>
          ))}
        </ul>
      )}
    </section>
  )
}

export default function ProductRecipesTab({ productId, canReadRecipes }) {
  const [result, setResult] = useState(null)
  const [error, setError] = useState(null)
  const [attempt, setAttempt] = useState(0)

  useEffect(() => {
    if (!productId || !canReadRecipes) return
    const controller = new AbortController()
    setResult(null)
    setError(null)
    api.get('/products/recipe-usage', { params: { id: productId }, signal: controller.signal })
      .then(({ data }) => {
        if (controller.signal.aborted) return
        if (!Array.isArray(data.baseRecipes) || !Array.isArray(data.fichas)) throw new Error('Respuesta no válida')
        setResult(data)
      })
      .catch(err => {
        if (controller.signal.aborted) return
        setError(err.response?.status === 403 ? 'No tienes permisos para consultar las recetas de este producto.' : 'No se pudo cargar el listado de recetas.')
      })
    return () => controller.abort()
  }, [productId, canReadRecipes, attempt])

  if (!productId) return <p className="text-sm text-gray-600">Guarda el producto antes de consultar dónde se utiliza.</p>
  if (!canReadRecipes) return <p className="text-sm text-gray-600">Tu cuenta no tiene acceso al módulo de recetas.</p>
  if (error) return <div className="space-y-3"><p role="alert" className="text-sm text-symbio-red">{error}</p><button type="button" className="btn-outline btn-sm" onClick={() => setAttempt(n => n + 1)}>Reintentar</button></div>
  if (!result) return <p role="status" className="text-sm text-gray-600">Cargando recetas…</p>

  return (
    <div className="space-y-3">
      {(result.baseRecipes.length > 0 || result.fichas.length > 0) && <p className="text-xs text-gray-600">Los enlaces se abren en una pestaña nueva.</p>}
      <div className="grid gap-3 sm:grid-cols-2">
        <RecipeList title="Recetas base" items={result.baseRecipes} route="/dashboard/base-recipes" empty="No hay recetas base vinculadas." />
        <RecipeList title="Fichas técnicas" items={result.fichas} route="/dashboard/fichas-tecnicas" empty="No hay fichas técnicas vinculadas." />
      </div>
    </div>
  )
}
