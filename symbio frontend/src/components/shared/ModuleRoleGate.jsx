import { Lock } from 'lucide-react'
import useAuthStore from '../../hooks/useAuthStore'

const tenantRoles = ['admin', 'management', 'chef_ejecutivo']

export default function ModuleRoleGate({ title, allowSuperAdmin = false, restrictRole = true, children }) {
  const user = useAuthStore(state => state.user)
  const role = user?.role
  const isDemo = (user?.license_status ?? user?.licenseStatus) === 'demo' || (user?.plan_code ?? user?.planCode) === 'demo'
  if (allowSuperAdmin && role === 'superadmin') return children
  if (!isDemo && (!restrictRole || tenantRoles.includes(role))) return children
  return <div className="space-y-5">
    <h1 className="text-2xl font-bold text-symbio-black">{title}</h1>
    <div className="card flex items-start gap-3" role="status">
      <Lock size={18} className="text-symbio-red shrink-0" />
      <div><p className="font-semibold">Acceso restringido</p><p className="text-sm text-gray-500">{isDemo ? `${title} no está incluido en la licencia Demo.` : 'Solo Admin, Management y Chef Ejecutivo pueden usar este módulo.'}</p></div>
    </div>
  </div>
}
