import { useState, useEffect } from 'react'
import { Briefcase, Users, FileText, ClipboardList, Receipt, CreditCard, TrendingDown, Eye, Tag, FileBarChart, X, Calendar } from 'lucide-react'
import useAuthStore from '../../hooks/useAuthStore'
import PresupuestosTab from './PresupuestosTab'
import TrabajosTab from './TrabajosTab'
import GastosTab from './GastosTab'
import VisitasTab from './VisitasTab'
import AlbaranesTab from './AlbaranesTab'
import FacturasTab from './FacturasTab'
import HistorialTab from './HistorialTab'
import ServiciosTab from './ServiciosTab'
import api from '../../utils/api'
import ModuleOverview from '../../components/shared/ModuleOverview'


const TABS = [
  { id: 'presupuestos', label: 'Presupuestos', icon: FileText },
  { id: 'trabajos',     label: 'Trabajos',     icon: ClipboardList },
  { id: 'albaranes',    label: 'Albaranes',    icon: Receipt },
  { id: 'facturas',     label: 'Facturas',     icon: CreditCard },
  { id: 'gastos',       label: 'Gastos',       icon: TrendingDown },
  { id: 'visitas',      label: 'Visitas',      icon: Eye },
  { id: 'historial',    label: 'Historial',    icon: Users },
  { id: 'servicios',    label: 'Servicios',    icon: Tag },
]

function ModalCierre({ onClose }) {
  const { user } = useAuthStore()
  const [clientes, setClientes] = useState([])
  const [bcId, setBcId] = useState('')
  const [fechaInicio, setFechaInicio] = useState(() => {
    const d = new Date(); d.setDate(1); return d.toISOString().slice(0,10)
  })
  const [fechaFin, setFechaFin] = useState(() => {
    const d = new Date(); d.setMonth(d.getMonth()+1,0); return d.toISOString().slice(0,10)
  })
  const [loading, setLoading] = useState(false)

  useEffect(() => {
    api.get('/business-clients?limit=200').then(r => setClientes(r.data.clients || [])).catch(()=>{})
  }, [])

  const handleGenerar = () => {
    if (!bcId || !fechaInicio || !fechaFin) return
    setLoading(true)
    const token = localStorage.getItem('accessToken')
    const url = `/api/consultoria/cierre-pdf?business_client_id=${bcId}&fecha_inicio=${fechaInicio}&fecha_fin=${fechaFin}&token=${token}`
    window.open(url, '_blank')
    setLoading(false)
    onClose()
  }

  return (
    <div className="fixed inset-0 bg-black/50 z-50 flex items-center justify-center p-4">
      <div className="bg-white rounded-2xl shadow-symbio-lg w-full max-w-md">
        <div className="flex items-center justify-between p-5 border-b border-gray-100">
          <div className="flex items-center gap-2">
            <FileBarChart size={18} className="text-symbio-red" />
            <h2 className="font-bold text-symbio-black">Cierre de Período</h2>
          </div>
          <button onClick={onClose} className="text-gray-400 hover:text-gray-600"><X size={18}/></button>
        </div>
        <div className="p-5 space-y-4">
          <div>
            <label className="label">Cliente</label>
            <select className="input-field" value={bcId} onChange={e=>setBcId(e.target.value)}>
              <option value="">Selecciona un cliente...</option>
              {clientes.map(c=>(
                <option key={c.id} value={c.id}>{c.name}</option>
              ))}
            </select>
          </div>
          <div className="grid grid-cols-2 gap-3">
            <div>
              <label className="label">Fecha inicio</label>
              <input type="date" className="input-field" value={fechaInicio} onChange={e=>setFechaInicio(e.target.value)} />
            </div>
            <div>
              <label className="label">Fecha fin</label>
              <input type="date" className="input-field" value={fechaFin} onChange={e=>setFechaFin(e.target.value)} />
            </div>
          </div>
          <p className="text-xs text-gray-400">El informe incluirá facturas, trabajos, visitas, gastos y presupuestos del período seleccionado para ese cliente.</p>
        </div>
        <div className="flex gap-3 p-5 border-t border-gray-100">
          <button onClick={onClose} className="btn-outline flex-1">Cancelar</button>
          <button onClick={handleGenerar} disabled={!bcId||!fechaInicio||!fechaFin||loading} className="btn-primary flex-1 flex items-center justify-center gap-2">
            <FileBarChart size={14}/>
            {loading ? 'Generando...' : 'Generar PDF'}
          </button>
        </div>
      </div>
    </div>
  )
}

export default function ConsultoriaPage() {
  const { user } = useAuthStore()
  const [activeTab, setActiveTab] = useState('presupuestos')
  const [showCierre, setShowCierre] = useState(false)

  const isSuperAdmin = user?.role === 'superadmin'
  const isRafa = user?.email === 'rafa.dasilva@cookinup.es'
  const hasAccess = isSuperAdmin || isRafa || user?.mod_consultoria === 1

  if (!hasAccess) return (
    <ModuleOverview
      title="Consultoría"
      icon={Briefcase}
      description="Organiza tus servicios de asesoría gastronómica en SYMBIO: desde el primer presupuesto hasta el cierre del período de cada cliente."
      features={[
        ['Presupuestos y servicios', 'Prepara propuestas, define los servicios que ofreces y consulta el historial de cada cliente.', FileText],
        ['Trabajos, visitas y gastos', 'Registra el trabajo realizado, los gastos y las visitas de seguimiento.', ClipboardList],
        ['Albaranes, facturas y cierres', 'Gestiona los documentos de cada servicio y genera informes de cierre en PDF por cliente y período.', Receipt],
      ]}
      canRequest={['admin', 'management'].includes(user?.role)}
    />
  )

  return (
    <div className="space-y-4">
      {showCierre && <ModalCierre onClose={() => setShowCierre(false)} />}

      <div className="flex items-center justify-between">
        <div>
          <h1 className="text-2xl font-bold text-symbio-black flex items-center gap-2">
            <Briefcase size={24} className="text-symbio-red" />Consultoría
          </h1>
          <p className="text-gray-500 text-sm mt-1">Gestión de asesorías, presupuestos y facturación</p>
        </div>
        <button onClick={() => setShowCierre(true)} className="btn-outline flex items-center gap-2 text-sm">
          <FileBarChart size={15} />
          Cierre de Período
        </button>
      </div>

      <div className="bg-white rounded-xl shadow-symbio overflow-hidden">
        <div className="flex overflow-x-auto border-b border-gray-100">
          {TABS.map(tab => (
            <button key={tab.id} onClick={() => setActiveTab(tab.id)}
              className={`flex items-center gap-1.5 px-4 py-3 text-xs font-semibold border-b-2 transition-colors whitespace-nowrap ${activeTab === tab.id ? 'border-symbio-red text-symbio-red' : 'border-transparent text-gray-500 hover:text-gray-700'}`}>
              <tab.icon size={13} />{tab.label}
            </button>
          ))}
        </div>
        <div className="p-4 sm:p-6">
          {activeTab === 'presupuestos' && <PresupuestosTab />}
          {activeTab === 'trabajos'     && <TrabajosTab />}
          {activeTab === 'albaranes'    && <AlbaranesTab />}
          {activeTab === 'facturas'     && <FacturasTab />}
          {activeTab === 'gastos'       && <GastosTab />}
          {activeTab === 'visitas'      && <VisitasTab />}
          {activeTab === 'historial'    && <HistorialTab />}
          {activeTab === 'servicios'    && <ServiciosTab />}
        </div>
      </div>
    </div>
  )
}
