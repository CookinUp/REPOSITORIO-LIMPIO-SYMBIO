import { useState, useEffect } from 'react'
import { Outlet, NavLink, useNavigate, useLocation } from 'react-router-dom'
import { Truck, Package, BookOpen, FileText, Calculator, Scan, BookMarked, Users, Smartphone, CreditCard, User, LogOut, Menu, LayoutDashboard, ShieldCheck, Building2, UserCheck, X, UtensilsCrossed, ClipboardList, Briefcase, ClipboardCheck, Settings, ShoppingCart, Wrench, MessageCircle, HelpCircle, BookMarked as BookMarkedIcon, TrendingDown, BarChart2, FileSignature, ChefHat } from 'lucide-react'
import api from '../../utils/api'
import useAuthStore from '../../hooks/useAuthStore'
import AutoLogout from './AutoLogout'
import useLangStore from '../../hooks/useTranslation'
import NotificacionesBell from './NotificacionesBell'
import toast from 'react-hot-toast'

function LangSelector() {
  const { lang, setLang } = useLangStore()
  return (
    <div className="flex items-center gap-1 px-4 py-2">
      <span className="text-xs text-gray-400 mr-1">Idioma:</span>
      <button
        onClick={() => setLang('es')}
        className={`flex items-center gap-1 px-2 py-1 rounded-md text-xs font-medium transition-colors ${lang === 'es' ? 'bg-symbio-red text-white' : 'bg-gray-100 text-gray-600 hover:bg-gray-200'}`}
      >
        🇪🇸 ES
      </button>
      <button
        onClick={() => setLang('en')}
        className={`flex items-center gap-1 px-2 py-1 rounded-md text-xs font-medium transition-colors ${lang === 'en' ? 'bg-symbio-red text-white' : 'bg-gray-100 text-gray-600 hover:bg-gray-200'}`}
      >
        🇬🇧 EN
      </button>
    </div>
  )
}

function SidebarGroup({ label, icon: Icon, children, defaultOpen = false }) {
  const [open, setOpen] = useState(defaultOpen)
  return (
    <div className="mb-0.5">
      <button onClick={() => setOpen(o => !o)}
        className="w-full flex items-center gap-2 px-3 py-2 rounded-lg text-xs font-semibold text-gray-500 uppercase tracking-wider hover:bg-symbio-beige transition-colors">
        <Icon size={13} className="flex-shrink-0" />
        <span className="flex-1 text-left">{label}</span>
        <svg className={`w-3 h-3 transition-transform flex-shrink-0 ${open ? 'rotate-180' : ''}`} fill="none" viewBox="0 0 24 24" stroke="currentColor"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M19 9l-7 7-7-7" /></svg>
      </button>
      {open && <div className="ml-2 mt-0.5 space-y-0.5">{children}</div>}
    </div>
  )
}

function SidebarItem({ item, onClose }) {
  const ItemVisual = () => item.logo ? (
    <span className="flex h-7 w-9 flex-shrink-0 items-center justify-center overflow-hidden rounded-md bg-white/95 p-0.5" aria-hidden="true">
      <img src={item.logo} alt="" className="h-full w-full object-contain" />
    </span>
  ) : <item.icon size={16} className="flex-shrink-0" />
  if (item.dimmed) return (
    <div className="sidebar-link opacity-30 cursor-not-allowed select-none text-sm" title="Módulo no disponible para tu rol">
      <ItemVisual /><span className="truncate">{item.label}</span><span className="ml-auto text-xs">🔒</span>
    </div>
  )
  if (item.disabled) return (
    <div className="sidebar-link opacity-50 cursor-not-allowed select-none text-sm">
      <ItemVisual /><span className="truncate">{item.label}</span>
    </div>
  )
  if (item.locked) return (
    <a href="mailto:admin@cookinup.es" className="sidebar-link opacity-70 text-sm group" title={item.lockMsg || 'Módulo no contratado'}>
      <ItemVisual />
      <span className="truncate">{item.label}</span>
      <span className="ml-auto text-xs">🔒</span>
      <span className="hidden group-hover:block absolute left-full ml-2 bg-symbio-black text-white text-xs rounded px-2 py-1 whitespace-nowrap z-50">{item.lockMsg}</span>
    </a>
  )
  return (
    <NavLink to={item.to} end={item.end}
      className={({ isActive }) => `sidebar-link text-sm ${isActive ? 'active' : ''}`}
      onClick={onClose}>
      <ItemVisual /><span className="truncate flex-1">{item.label}</span>
      {item.badge && <span className="ml-auto bg-symbio-red text-white text-xs rounded-full w-5 h-5 flex items-center justify-center font-bold flex-shrink-0">{item.badge > 9 ? '9+' : item.badge}</span>}
    </NavLink>
  )
}

function SidebarContent({ user, isSA, navItems, groups, onClose, onLogout, chatNoLeidos = 0 }) {
  const { t } = useLangStore()
  const location = useLocation()
  const statusBadge = () => {
    if (isSA) return null
    const s = user?.license_status || user?.licenseStatus
    if (!s) return null
    const map = { demo: 'badge-yellow', active: 'badge-green', grace_period: 'badge-orange', suspended: 'badge-red', pending_verification: 'badge-gray' }
    const labels = { demo: 'Demo', active: 'Activa', grace_period: 'Gracia', suspended: 'Suspendida', pending_verification: 'Pendiente' }
    return <span className={`${map[s] || 'badge-gray'} text-xs`}>{labels[s] || s}</span>
  }

  return (
    <div className="flex flex-col h-full">
      <div className="p-4 border-b border-gray-100 flex items-center justify-between">
        <div>
          <div>
            <img src="/logo-symbio.png" alt="SYMBIO" className="h-8 object-contain" onError={e => e.target.style.display='none'} />
            {isSA && (
              <div className="mt-1 flex items-center gap-1.5">
                <ShieldCheck size={12} className="text-symbio-red" />
                <span className="text-xs font-bold text-symbio-red uppercase tracking-wider">SuperAdmin</span>
              </div>
            )}
          </div>
        </div>
        <div className="flex items-center gap-1">
          {!isSA && <NotificacionesBell restaurantId={user?.restaurantId || null} />}
          {!isSA && chatNoLeidos > 0 && (
            <a href="/dashboard/chat" className="relative p-1.5 rounded-lg bg-symbio-red text-white animate-pulse-slow" title={`${chatNoLeidos} mensaje${chatNoLeidos > 1 ? 's' : ''} nuevo${chatNoLeidos > 1 ? 's' : ''} en el chat`}>
              <MessageCircle size={18} />
              <span className="absolute -top-1 -right-1 bg-white text-symbio-red text-xs rounded-full w-4 h-4 flex items-center justify-center font-bold border border-symbio-red">
                {chatNoLeidos > 9 ? '9+' : chatNoLeidos}
              </span>
            </a>
          )}
          <a href="/guia-rapida.html" target="_blank" rel="noopener noreferrer"
            className="p-1.5 rounded-lg hover:bg-symbio-beige text-gray-400 hover:text-symbio-red transition-colors"
            title="Ayuda y manuales">
            <HelpCircle size={18} />
          </a>
          <button onClick={onClose} className="lg:hidden p-1.5 rounded-lg hover:bg-symbio-beige text-gray-500">
            <X size={18} />
          </button>
        </div>
      </div>
      <nav className="flex-1 p-2 overflow-y-auto">
        {groups ? groups.map((group, gi) => {
          if (group.type === 'single') return <SidebarItem key={gi} item={group.item} onClose={onClose} />
          const isGroupActive = group.items.some(item => item.to !== '/dashboard' && location.pathname.startsWith(item.to))
          return (
            <SidebarGroup key={gi} label={group.label} icon={group.icon} defaultOpen={isGroupActive || group.defaultOpen}>
              {group.items.map((item, ii) => <SidebarItem key={ii} item={item} onClose={onClose} />)}
              {group.appccUpsell && <div className="mx-1 mt-2 rounded-xl border border-green-200 bg-green-50 p-3">
                <p className="text-xs font-bold text-green-800">Control APPCC digital</p>
                <p className="text-[11px] leading-4 text-green-700 mt-1">Digitaliza temperaturas, limpiezas, trazabilidad, incidencias y cierres por restaurante.</p>
                <a href="mailto:admin@cookinup.es?subject=Contrataci%C3%B3n%20m%C3%B3dulo%20APPCC%20SYMBIO" className="mt-2 inline-flex w-full items-center justify-center rounded-lg bg-green-700 px-2.5 py-2 text-[11px] font-bold text-white hover:bg-green-800 transition-colors">Solicitar contratación</a>
              </div>}
            </SidebarGroup>
          )
        }) : navItems.map((item, i) => <SidebarItem key={i} item={item} onClose={onClose} />)}
      </nav>
      <div className="p-3 border-t border-gray-100">
        <div className="flex items-center gap-3 mb-2 px-2">
          
          <div className="min-w-0 flex-1">
            <p className="text-xs font-semibold text-symbio-black truncate">
              {user?.firstName || user?.first_name} {user?.lastName || user?.last_name}
            </p>
            <div className="flex items-center gap-1 mt-0.5">{statusBadge()}</div>
          </div>
        </div>
        {/* Selector de idioma */}
        <LangSelector />
        {/* Ayuda */}
        <div className="flex gap-1 mb-1">
          <a href="/guia-rapida.html" target="_blank" rel="noopener noreferrer"
            className="flex-1 flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs text-gray-500 hover:bg-symbio-beige hover:text-symbio-black transition-colors">
            <HelpCircle size={14} /><span>Guía rápida</span>
          </a>
          <a href="/manual.html" target="_blank" rel="noopener noreferrer"
            className="flex-1 flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs text-gray-500 hover:bg-symbio-beige hover:text-symbio-black transition-colors">
            <BookOpen size={14} /><span>Manual</span>
          </a>
        </div>
        {/* Redes sociales */}
        <div className="flex items-center justify-center gap-2 mb-2 px-2">
          <a href="https://www.instagram.com/cookinupgastronomia/" target="_blank" rel="noopener noreferrer"
            className="p-1.5 rounded-lg text-gray-400 hover:text-pink-500 hover:bg-pink-50 transition-colors" title="Instagram">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zm0-2.163c-3.259 0-3.667.014-4.947.072-4.358.2-6.78 2.618-6.98 6.98-.059 1.281-.073 1.689-.073 4.948 0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98 1.281.058 1.689.072 4.948.072 3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98-1.281-.059-1.69-.073-4.949-.073zm0 5.838c-3.403 0-6.162 2.759-6.162 6.162s2.759 6.163 6.162 6.163 6.162-2.759 6.162-6.163c0-3.403-2.759-6.162-6.162-6.162zm0 10.162c-2.209 0-4-1.79-4-4 0-2.209 1.791-4 4-4s4 1.791 4 4c0 2.21-1.791 4-4 4zm6.406-11.845c-.796 0-1.441.645-1.441 1.44s.645 1.44 1.441 1.44c.795 0 1.439-.645 1.439-1.44s-.644-1.44-1.439-1.44z"/></svg>
          </a>
          <a href="https://www.linkedin.com/in/rafa-da-silva-cookinup/" target="_blank" rel="noopener noreferrer"
            className="p-1.5 rounded-lg text-gray-400 hover:text-blue-600 hover:bg-blue-50 transition-colors" title="LinkedIn">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><path d="M20.447 20.452h-3.554v-5.569c0-1.328-.027-3.037-1.852-3.037-1.853 0-2.136 1.445-2.136 2.939v5.667H9.351V9h3.414v1.561h.046c.477-.9 1.637-1.85 3.37-1.85 3.601 0 4.267 2.37 4.267 5.455v6.286zM5.337 7.433c-1.144 0-2.063-.926-2.063-2.065 0-1.138.92-2.063 2.063-2.063 1.14 0 2.064.925 2.064 2.063 0 1.139-.925 2.065-2.064 2.065zm1.782 13.019H3.555V9h3.564v11.452zM22.225 0H1.771C.792 0 0 .774 0 1.729v20.542C0 23.227.792 24 1.771 24h20.451C23.2 24 24 23.227 24 22.271V1.729C24 .774 23.2 0 22.222 0h.003z"/></svg>
          </a>
          <a href="https://www.youtube.com/@cookinupgastroturras" target="_blank" rel="noopener noreferrer"
            className="p-1.5 rounded-lg text-gray-400 hover:text-red-600 hover:bg-red-50 transition-colors" title="YouTube">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><path d="M23.495 6.205a3.007 3.007 0 0 0-2.088-2.088c-1.87-.501-9.396-.501-9.396-.501s-7.507-.01-9.396.501A3.007 3.007 0 0 0 .527 6.205a31.247 31.247 0 0 0-.522 5.805 31.247 31.247 0 0 0 .522 5.783 3.007 3.007 0 0 0 2.088 2.088c1.868.502 9.396.502 9.396.502s7.506 0 9.396-.502a3.007 3.007 0 0 0 2.088-2.088 31.247 31.247 0 0 0 .5-5.783 31.247 31.247 0 0 0-.5-5.805zM9.609 15.601V8.408l6.264 3.602z"/></svg>
          </a>
          <a href="https://www.facebook.com/CookinUpServices" target="_blank" rel="noopener noreferrer"
            className="p-1.5 rounded-lg text-gray-400 hover:text-blue-700 hover:bg-blue-50 transition-colors" title="Facebook">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/></svg>
          </a>
          <a href="https://x.com/CookingUp" target="_blank" rel="noopener noreferrer"
            className="p-1.5 rounded-lg text-gray-400 hover:text-gray-900 hover:bg-gray-100 transition-colors" title="X (Twitter)">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-4.714-6.231-5.401 6.231H2.748l7.73-8.835L1.254 2.25H8.08l4.259 5.63zm-1.161 17.52h1.833L7.084 4.126H5.117z"/></svg>
          </a>
          <a href="mailto:admin@cookinup.es"
            className="p-1.5 rounded-lg text-gray-400 hover:text-symbio-red hover:bg-red-50 transition-colors" title="Email: admin@cookinup.es">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><path d="M20 4H4c-1.1 0-2 .9-2 2v12c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V6c0-1.1-.9-2-2-2zm0 4l-8 5-8-5V6l8 5 8-5v2z"/></svg>
          </a>
        </div>
        <button onClick={onLogout} className="sidebar-link w-full text-red-500 hover:bg-red-50 hover:text-red-600 text-sm">
          <LogOut size={16} /><span>{t('logout')}</span>
        </button>
      </div>
    </div>
  )
}

export default function DashboardLayout() {
  const { user, logout } = useAuthStore()
  const [chatNoLeidos, setChatNoLeidos] = useState(0)
  
  // Polling de no leídos del chat (pausado cuando la pestaña está oculta)
  useEffect(() => {
    if (!['empresa_basic','empresa_premium'].includes(user?.plan_code)) return
    const checkChat = async () => {
      if (document.hidden) return // No consultar si la pestaña está oculta
      try {
        const restId = user?.restaurantId || ''
        const r = await api.get(`/chat?action=no_leidos&restaurant_id=${restId}`)
        setChatNoLeidos(r.data.no_leidos || 0)
      } catch (e) {}
    }
    checkChat()
    const interval = setInterval(checkChat, 15000)
    // Al volver a la pestaña, actualizar inmediatamente
    const onVisible = () => { if (!document.hidden) checkChat() }
    document.addEventListener('visibilitychange', onVisible)
    return () => {
      clearInterval(interval)
      document.removeEventListener('visibilitychange', onVisible)
    }
  }, [user])
  const { t } = useLangStore()
  const navigate = useNavigate()
  const location = useLocation()
  const [sidebarOpen, setSidebarOpen] = useState(false)
  const isSA = user?.role === 'superadmin'

  const handleLogout = async () => {
    await logout()
    navigate('/login')
    toast.success('Sesión cerrada')
  }

  const superAdminNav = [
    { to: '/superadmin', icon: LayoutDashboard, label: t('dashboard'), end: true },
    { to: '/superadmin/licenses', icon: CreditCard, label: 'Licencias' },
    { to: '/superadmin/users', icon: Users, label: 'Usuarios' },
    { to: '/superadmin/billing', icon: Briefcase, label: 'Facturación SYMBIO' },
    { to: '/superadmin/empresa', icon: Building2, label: 'Perfil Empresa' },
    { to: '/superadmin/informe-clientes', icon: FileText, label: 'Informe Clientes' },
    { to: '/superadmin/gastos', icon: TrendingDown, label: 'Gastos' },
    { to: '/superadmin/balance', icon: BarChart2, label: 'Balance' },
    { to: '/superadmin/contratos', icon: FileSignature, label: 'Contratos' },
  ]

  const isStaff = user?.role === 'staff'
  const adminNav = []

  const adminGroups = [
    { type: 'single', item: { to: '/dashboard', icon: LayoutDashboard, label: t('dashboard'), end: true } },
    { type: 'single', item: { to: '/cookinup-ai', logo: '/cookinup-ai-logo.png', icon: ChefHat, label: "Cookin'Up AI" } },
    ...(user?.mod_recipes ? [{
      label: 'Recetario', icon: BookOpen, defaultOpen: true,
      items: [
        { to: '/dashboard/base-recipes', icon: BookOpen, label: t('baseRecipes') },
        { to: '/dashboard/fichas-tecnicas', icon: FileText, label: t('fichas') },
        { to: '/dashboard/calculadora', icon: Calculator, label: t('calculadora') },
      ]
    }] : []),
    ...(user?.mod_menus_carta || user?.mod_events ? [{
      label: 'Cartas & Menús', icon: BookMarked,
      items: [
        ...(user?.mod_menus_carta ? [{ to: isStaff ? '#' : '/dashboard/cartas', icon: BookMarked, label: t('cartas'), dimmed: isStaff }] : []),
        ...(user?.mod_events ? [{ to: isStaff ? '#' : '/dashboard/menus', icon: UtensilsCrossed, label: 'Menús Eventos', dimmed: isStaff }] : []),
      ]
    }] : []),
    ...(user?.mod_suppliers || user?.mod_products ? [{
      label: 'Ingredientes', icon: ShoppingCart,
      items: [
        ...(user?.mod_suppliers ? [{ to: isStaff ? '#' : '/dashboard/suppliers', icon: Truck, label: t('suppliers'), dimmed: isStaff }] : []),
        ...(user?.mod_products ? [{ to: isStaff ? '#' : '/dashboard/products', icon: Package, label: t('products'), dimmed: isStaff }] : []),
        ...(user?.mod_products && ['admin', 'management', 'chef_ejecutivo'].includes(user?.role) ? [{ to: '/cookinup-ai/productsync', icon: Scan, label: 'ProductSync' }] : []),
      ]
    }] : []),
    ...(user?.mod_operations ? [{
      label: 'Operaciones', icon: Wrench,
      items: [
        { to: '/dashboard/operativas', icon: ClipboardList, label: 'Operativas' },
        { to: '/dashboard/semielaborados', icon: Package, label: 'Inventario Stock' },
      ]
    }] : []),
    {
      label: 'APPCC', icon: ClipboardCheck, defaultOpen: !user?.mod_appcc_registros,
      appccUpsell: !user?.mod_appcc_registros && user?.role === 'admin',
      items: user?.mod_appcc_registros ? [
        { to: '/dashboard/appcc-registros', icon: ClipboardCheck, label: 'Panel APPCC' },
        { to: '/dashboard/appcc-registros/equipos', icon: Settings, label: 'Equipos y plantillas' },
        { to: '/dashboard/appcc-registros/registros', icon: FileText, label: 'Registros de control' },
        { to: '/dashboard/appcc-registros/cierres', icon: ShieldCheck, label: 'Cierres e informes' },
      ] : [
        { to: '#', icon: ClipboardCheck, label: 'Módulo APPCC', dimmed: true },
      ]
    },
    // CHAT - disponible para Symbio One y Enterprise (no cocineros)
    ...(['empresa_basic','empresa_premium'].includes(user?.plan_code) ? [{
      label: 'Comunicación', icon: MessageCircle,
      items: [
        { to: '/dashboard/chat', icon: MessageCircle, label: 'Chat del equipo', badge: chatNoLeidos > 0 ? chatNoLeidos : null },
      ]
    }] : []),
    ...(user?.mod_clients ? [{
      label: 'Administración', icon: Building2,
      items: [
        { to: isStaff ? '#' : '/dashboard/restaurants', icon: Building2, label: t('restaurants'), dimmed: isStaff },
        { to: isStaff ? '#' : '/dashboard/clients', icon: UserCheck, label: t('clients'), dimmed: isStaff },
        ...(!isStaff ? [{ to: '/dashboard/users', icon: Users, label: t('users') }] : []),
      ]
    }] : []),
    ...((['admin','management'].includes(user?.role)) ? [{
      label: 'Consultoría', icon: Briefcase,
      items: [
        ...(user?.mod_consultoria ? [
          { to: '/dashboard/consultoria', icon: Briefcase, label: 'Consultoría' }
        ] : [
          { to: '/dashboard/consultoria', icon: Briefcase, label: 'Consultoría', locked: true, lockMsg: '18€/mes · Contacta admin@cookinup.es' }
        ])
      ]
    }] : []),
    {
      label: 'Configuración', icon: Settings,
      items: [
        { to: '/dashboard/profile', icon: User, label: t('profile') },
        ...(!isStaff ? [{ to: '/dashboard/license', icon: CreditCard, label: t('myLicense') }] : []),
        { to: '/dashboard/devices', icon: Smartphone, label: t('devices') },
      ]
    },
  ]

  const navItems = isSA
    ? [...superAdminNav, { to: '/cookinup-ai', logo: '/cookinup-ai-logo.png', icon: ChefHat, label: "Cookin'Up AI" }]
    : adminNav

  const bottomNavItems = navItems.slice(0, 4)

  const sidebarProps = {
    user,
    isSA,
    navItems,
    groups: isSA ? null : adminGroups,
    onClose: () => setSidebarOpen(false),
    onLogout: handleLogout,
    chatNoLeidos,
  }

  return (
    <div className="flex h-screen bg-symbio-beige overflow-hidden">
      {/* Sidebar desktop */}
      <aside className="hidden lg:flex flex-col w-60 xl:w-64 bg-white shadow-symbio flex-shrink-0">
        <SidebarContent {...sidebarProps} />
      </aside>

      {/* Overlay móvil */}
      {sidebarOpen && (
        <div className="fixed inset-0 z-40 bg-black/50 lg:hidden" onClick={() => setSidebarOpen(false)} />
      )}

      {/* Sidebar móvil drawer */}
      <aside className={`fixed inset-y-0 left-0 z-50 w-72 bg-white shadow-symbio-lg transform transition-transform duration-300 lg:hidden ${sidebarOpen ? 'translate-x-0' : '-translate-x-full'}`}>
        <SidebarContent {...sidebarProps} />
      </aside>

      {/* Contenido principal */}
      <div className="flex-1 flex flex-col min-w-0 overflow-hidden">
        {/* Header móvil */}
        <header className="bg-white shadow-sm px-4 py-3 flex items-center justify-between lg:hidden flex-shrink-0">
          <button onClick={() => setSidebarOpen(true)} className="p-2 rounded-lg hover:bg-symbio-beige">
            <Menu size={20} />
          </button>
          <img src="/logo-symbio.png" alt="SYMBIO" className="h-7 object-contain" onError={e => e.target.style.display='none'} />
          <div className="flex items-center gap-1">
            {chatNoLeidos > 0 && (
              <a href="/dashboard/chat" className="relative p-1.5 rounded-lg bg-symbio-red text-white" title={`${chatNoLeidos} mensajes nuevos`}>
                <MessageCircle size={18} />
                <span className="absolute -top-1 -right-1 bg-white text-symbio-red text-xs rounded-full w-4 h-4 flex items-center justify-center font-bold border border-symbio-red">
                  {chatNoLeidos > 9 ? '9+' : chatNoLeidos}
                </span>
              </a>
            )}
            <a href="/guia-rapida.html" target="_blank" rel="noopener noreferrer"
              className="p-1.5 rounded-lg hover:bg-symbio-beige text-gray-400"
              title="Ayuda">
              <HelpCircle size={18} />
            </a>
            <NavLink to={isSA ? '/superadmin' : '/dashboard/profile'} className="p-1">
              <div className="w-8 h-8 rounded-full bg-symbio-red flex items-center justify-center text-white font-bold text-xs">
                {(user?.firstName || user?.first_name || 'U')[0].toUpperCase()}
              </div>
            </NavLink>
          </div>
        </header>

        {window.location.hostname === 'dev.symbio.cookinup.es' && (
          <div className="bg-orange-500 text-white text-center text-xs sm:text-sm font-bold tracking-wide py-2 px-3 shadow-sm flex-shrink-0">
            ENTORNO DE DESARROLLO
          </div>
        )}

        {/* Contenido */}
        <main className="flex-1 overflow-y-auto p-3 sm:p-4 lg:p-6 pb-20 sm:pb-4">
          <Outlet />
        </main>

        {/* Barra inferior móvil */}
        <nav className="sm:hidden fixed bottom-0 left-0 right-0 bg-white border-t border-gray-200 z-30 flex items-center justify-around px-1 py-1">
          {bottomNavItems.map(item => {
            const isActive = item.end
              ? location.pathname === item.to
              : location.pathname.startsWith(item.to)
            return (
              <NavLink
                key={item.to}
                to={item.to}
                end={item.end}
                className="flex flex-col items-center gap-0.5 px-2 py-1.5 rounded-lg min-w-0"
              >
                <item.icon size={20} className={isActive ? 'text-symbio-red' : 'text-gray-400'} />
                <span className={`text-xs truncate max-w-[56px] ${isActive ? 'text-symbio-red font-semibold' : 'text-gray-400'}`}>
                  {item.label}
                </span>
              </NavLink>
            )
          })}
          <button onClick={() => setSidebarOpen(true)} className="flex flex-col items-center gap-0.5 px-2 py-1.5 rounded-lg">
            <Menu size={20} className="text-gray-400" />
            <span className="text-xs text-gray-400">Más</span>
          </button>
        </nav>
      </div>
      <AutoLogout />
    </div>
  )
}