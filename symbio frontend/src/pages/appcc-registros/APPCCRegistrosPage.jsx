import { useState, useEffect } from 'react'
import { ClipboardCheck, Thermometer, FileText, ChevronRight, AlertTriangle, CheckCircle } from 'lucide-react'
import { NavLink, Outlet, useLocation } from 'react-router-dom'
import api from '../../utils/api'
import useAuthStore from '../../hooks/useAuthStore'
import ModuleOverview from '../../components/shared/ModuleOverview'

export default function APPCCRegistrosPage() {
  const { user } = useAuthStore()
  const location = useLocation()
  const [hasAccess, setHasAccess] = useState(null)
  const [stats, setStats] = useState(null)
  const [revision, setRevision] = useState(0)

  useEffect(() => {
    const controller = new AbortController()
    const { signal } = controller
    api.get('/licenses/my-license', { signal })
      .then(r => {
        if (signal.aborted) return
        const lic = r.data.license
        const access = lic?.mod_appcc_registros || user?.role === 'superadmin'
        setHasAccess(access)
        if (access) {
          const localDate = new Intl.DateTimeFormat('en-CA', { timeZone: 'Europe/Madrid', year: 'numeric', month: '2-digit', day: '2-digit' }).format(new Date())
          api.get('/appcc-registros/v2/kpi', { params: { local_date: localDate }, signal }).then(k => { if (!signal.aborted) setStats(k.data) }).catch(() => { if (!signal.aborted) setStats(null) })
        }
      })
      .catch(() => { if (!signal.aborted) setHasAccess('error') })
    return () => controller.abort()
  }, [user, revision])

  if (hasAccess === null) return <div className="flex justify-center py-20"><div className="spinner w-10 h-10" /></div>

  if (hasAccess === 'error') return (
    <section className="card space-y-3">
      <h1 className="text-xl font-bold">Registros APPCC</h1>
      <p role="alert" className="text-sm text-gray-600">No se pudo comprobar el acceso al módulo.</p>
      <button type="button" className="btn-primary" onClick={() => { setHasAccess(null); setRevision(value => value + 1) }}>Reintentar</button>
    </section>
  )

  if (!hasAccess) return (
    <ModuleOverview
      title="Registros APPCC"
      icon={ClipboardCheck}
      description="Digitaliza los controles de higiene y seguridad alimentaria de cada restaurante y consulta su seguimiento desde SYMBIO."
      features={[
        ['Equipos y plantillas', 'Configura los elementos que se controlan, como cámaras frigoríficas, freidoras y superficies.', Thermometer],
        ['Controles e incidencias', 'Registra temperaturas, limpiezas y trazabilidad; consulta las incidencias y documenta su resolución.', CheckCircle],
        ['Seguimiento y cierres', 'Revisa los días con y sin registros, realiza cierres mensuales y exporta informes en PDF.', FileText],
      ]}
      canRequest={user?.role === 'admin'}
    />
  )

  const isRoot = location.pathname === '/dashboard/appcc-registros' || location.pathname === '/dashboard/appcc-registros/'

  if (!isRoot) return <Outlet />

  return (
    <div className="space-y-6 animate-fade-in">
      <div className="flex items-center justify-between flex-wrap gap-3">
        <div>
          <h1 className="text-2xl font-bold flex items-center gap-2">
            <ClipboardCheck size={24} className="text-symbio-red" />
            Registros de Control APPCC
          </h1>
          <p className="text-sm text-gray-500 mt-1">Gestión de controles sanitarios y trazabilidad</p>
        </div>
      </div>

      {stats && (
        <div className="grid grid-cols-2 lg:grid-cols-4 gap-3">
          <div className={`card text-center ${stats.appccDiasSin > 0 ? 'bg-orange-50 border border-orange-200' : 'bg-green-50 border border-green-200'}`}><p className={`text-2xl font-bold ${stats.appccDiasSin > 0 ? 'text-orange-600' : 'text-green-600'}`}>{stats.appccCumplimiento ?? 0}%</p><p className="text-xs text-gray-500">Cumplimiento APPCC</p></div>
          <div className="card text-center"><p className="text-2xl font-bold text-green-600">{stats.appccDiasCon ?? 0}</p><p className="text-xs text-gray-500">Días con registros</p></div>
          <div className={`card text-center ${stats.appccDiasSin > 0 ? 'bg-orange-50 border border-orange-200' : ''}`}><p className={`text-2xl font-bold ${stats.appccDiasSin > 0 ? 'text-orange-600' : 'text-green-600'}`}>{stats.appccDiasSin ?? 0}</p><p className="text-xs text-gray-500">Días sin registros</p></div>
          <div className={`card text-center ${stats.incidenciasAppcc > 0 ? 'bg-red-50 border border-red-200' : ''}`}><p className={`text-2xl font-bold ${stats.incidenciasAppcc > 0 ? 'text-red-600' : 'text-green-600'}`}>{stats.incidenciasAppcc ?? 0}</p><p className="text-xs text-gray-500">Incidencias abiertas</p></div>
        </div>
      )}

      <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
        <NavLink to="equipos" className="card-hover flex items-center gap-4 p-5">
          <div className="w-12 h-12 rounded-xl bg-blue-100 flex items-center justify-center flex-shrink-0">
            <Thermometer size={24} className="text-blue-600" />
          </div>
          <div className="flex-1">
            <p className="font-bold">Equipos y elementos</p>
            <p className="text-xs text-gray-500">Cámaras, freidoras, superficies...</p>
          </div>
          <ChevronRight size={16} className="text-gray-400" />
        </NavLink>

        <NavLink to="registros" className="card-hover flex items-center gap-4 p-5">
          <div className="w-12 h-12 rounded-xl bg-green-100 flex items-center justify-center flex-shrink-0">
            <CheckCircle size={24} className="text-green-600" />
          </div>
          <div className="flex-1">
            <p className="font-bold">Registros de control</p>
            <p className="text-xs text-gray-500">Rellenar y consultar controles</p>
          </div>
          <ChevronRight size={16} className="text-gray-400" />
        </NavLink>

        <NavLink to="cierres" className="card-hover flex items-center gap-4 p-5">
          <div className="w-12 h-12 rounded-xl bg-purple-100 flex items-center justify-center flex-shrink-0">
            <FileText size={24} className="text-purple-600" />
          </div>
          <div className="flex-1">
            <p className="font-bold">Cierres mensuales</p>
            <p className="text-xs text-gray-500">Cerrar mes y exportar PDF</p>
          </div>
          <ChevronRight size={16} className="text-gray-400" />
        </NavLink>
      </div>

      <div className="card bg-amber-50 border border-amber-200">
        <div className="flex items-start gap-3">
          <AlertTriangle size={18} className="text-amber-600 mt-0.5 flex-shrink-0" />
          <div>
            <p className="font-semibold text-amber-800 text-sm">Normativa aplicable</p>
            <p className="text-xs text-amber-700 mt-1">
              Este módulo cumple con el <strong>Reglamento CE 852/2004</strong> sobre higiene alimentaria y el <strong>RD 3484/2000</strong> de normas de higiene para la elaboración, distribución y comercio de comidas preparadas.
            </p>
          </div>
        </div>
      </div>
    </div>
  )
}
