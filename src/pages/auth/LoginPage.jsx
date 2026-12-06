import { useState } from 'react'
import { Link, useNavigate } from 'react-router-dom'
import { useForm } from 'react-hook-form'
import { Eye, EyeOff, LogIn, UserPlus, Mail } from 'lucide-react'
import toast from 'react-hot-toast'
import useAuthStore from '../../hooks/useAuthStore'
import api from '../../utils/api'
export default function LoginPage() {
  const { login } = useAuthStore(); const navigate = useNavigate()
  const [showPwd, setShowPwd] = useState(false); const [loading, setLoading] = useState(false)
  const [emailNoVerificado, setEmailNoVerificado] = useState(null)
  const [resending, setResending] = useState(false)
  const { register, handleSubmit, getValues, formState: { errors } } = useForm()
  const onSubmit = async (data) => {
    setLoading(true); setEmailNoVerificado(null)
    try { const user = await login(data.email, data.password); toast.success(`¡Bienvenido!`); navigate(user.role === 'superadmin' ? '/superadmin' : '/dashboard') }
    catch (err) {
      const msg = err.response?.data?.error || 'Error al iniciar sesión'
      if (msg.toLowerCase().includes('verif') || msg.toLowerCase().includes('activ')) {
        setEmailNoVerificado(data.email)
      }
      toast.error(msg)
    }
    finally { setLoading(false) }
  }
  const resendVerification = async () => {
    const email = emailNoVerificado || getValues('email')
    if (!email) { toast.error('Introduce tu email primero'); return }
    setResending(true)
    try {
      await api.post('/auth/resend-verification', { email })
      toast.success('Email de verificación reenviado. Revisa tu bandeja de entrada.')
      setEmailNoVerificado(null)
    } catch (err) {
      toast.error(err.response?.data?.error || 'Error al reenviar el email')
    } finally { setResending(false) }
  }
  return (
    <div className="min-h-screen bg-symbio-black flex">
      <div className="hidden lg:flex flex-1 flex-col items-center justify-between p-12">
        <div className="text-center w-full max-w-sm">
          <img src="/logo-symbio.png" alt="SYMBIO" className="h-20 object-contain mx-auto mb-6 brightness-0 invert" onError={e => e.target.style.display="none"} />
          <p className="text-white/60 text-lg mb-8">Gestión profesional de cocina</p>
          <div className="space-y-3 text-left">
            {[
              "Fichas técnicas con escandallos y alérgenos",
              "Gestión de ingredientes y proveedores",
              "Recetas base, subrecetas y calculadora",
              "Cartas y menús de eventos escandallados",
              "Ingeniería de menús y análisis de rentabilidad",
              "Operativas diarias con etiquetas QR",
              "Inventario de semielaborados con alertas",
              "Registros APPCC digitales y normativos",
              "Módulo de consultoría y presupuestos",
              "Exportación a PDF, Excel y checklist",
            ].map(f => (
              <div key={f} className="flex items-center gap-3 text-white/70">
                <div className="w-2 h-2 rounded-full bg-symbio-red flex-shrink-0" />
                <span className="text-sm">{f}</span>
              </div>
            ))}
          </div>
        </div>
        {/* Frase al pie */}
        <div className="w-full max-w-sm mt-8 pt-6 border-t border-white/20">
          <p className="text-white/65 text-sm leading-relaxed italic text-center">
            Symbio by Cookin'Up es más que tecnología: es experiencia, criterio y oficio transformados en un sistema que mejora el futuro de la hostelería.
          </p>
        </div>
      </div>
      <div className="flex-1 flex items-center justify-center p-6 bg-symbio-beige">
        <div className="w-full max-w-md">
          <div className="lg:hidden mb-8 text-center"><img src="/logo-symbio.png" alt="SYMBIO" className="h-14 object-contain mx-auto" onError={e => e.target.style.display="none"} /></div>
          {/* Logo CookinUp encima del formulario */}
          <div className="flex justify-center mb-6">
            <img src="/logo-cookinup.png" alt="CookinUp" className="h-16 object-contain opacity-90" onError={e => e.target.style.display="none"} />
          </div>
          <div className="card">
            <h1 className="text-2xl font-bold text-symbio-black mb-1">Iniciar sesión</h1>
            <p className="text-gray-500 text-sm mb-6">Accede a tu cuenta SYMBIO</p>
            <form onSubmit={handleSubmit(onSubmit)} className="space-y-4">
              <div><label className="label">Email</label><input {...register('email', { required: 'Requerido', pattern: { value: /\S+@\S+\.\S+/, message: 'Email inválido' } })} type="email" autoComplete="email" placeholder="tu@email.com" className={`input-field ${errors.email ? 'input-error' : ''}`} />{errors.email && <p className="error-msg">{errors.email.message}</p>}</div>
              <div><label className="label">Contraseña</label>
                <div className="relative"><input {...register('password', { required: 'Requerida' })} type={showPwd ? 'text' : 'password'} autoComplete="current-password" placeholder="••••••••" className={`input-field pr-10 ${errors.password ? 'input-error' : ''}`} /><button type="button" onClick={() => setShowPwd(!showPwd)} className="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400">{showPwd ? <EyeOff size={18} /> : <Eye size={18} />}</button></div>
                {errors.password && <p className="error-msg">{errors.password.message}</p>}
              </div>
              <div className="flex justify-end"><Link to="/forgot-password" className="text-sm text-symbio-red hover:underline">¿Olvidaste tu contraseña?</Link></div>
              <button type="submit" disabled={loading} className="btn-primary w-full btn-lg">{loading ? <div className="spinner w-5 h-5" /> : <><LogIn size={18} />Entrar</>}</button>
            </form>
            {/* Aviso email no verificado */}
            {emailNoVerificado && (
              <div className="mt-4 bg-amber-50 border border-amber-200 rounded-xl p-4">
                <p className="text-sm text-amber-800 font-semibold mb-1">📧 Email pendiente de verificación</p>
                <p className="text-xs text-amber-700 mb-3">Tu cuenta aún no está verificada. Revisa tu bandeja de entrada (y la carpeta de spam) o reenvía el email de verificación.</p>
                <button type="button" onClick={resendVerification} disabled={resending} className="btn-primary btn-sm w-full flex items-center justify-center gap-2">
                  {resending ? <div className="spinner w-4 h-4" /> : <><Mail size={14} />Reenviar email de verificación</>}
                </button>
              </div>
            )}
            {/* Separador */}
            <div className="flex items-center gap-3 my-5">
              <div className="flex-1 h-px bg-gray-200" />
              <span className="text-xs text-gray-400 font-medium">¿Nuevo en SYMBIO?</span>
              <div className="flex-1 h-px bg-gray-200" />
            </div>
            {/* Botón crear cuenta prominente */}
            <Link to="/register" className="btn-outline w-full btn-lg flex items-center justify-center gap-2">
              <UserPlus size={18} />Crear cuenta gratuita
            </Link>
            <p className="text-center text-xs text-gray-400 mt-3">5 días de demo · Sin tarjeta de crédito</p>
          </div>
          {/* Redes sociales CookinUp */}
          <div className="flex items-center justify-center gap-4 mt-4 mb-2">
            <a href="https://www.instagram.com/cookinupgastronomia/" target="_blank" rel="noopener noreferrer" title="Instagram" className="text-gray-400 hover:text-symbio-red transition-colors">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zm0-2.163c-3.259 0-3.667.014-4.947.072-4.358.2-6.78 2.618-6.98 6.98-.059 1.281-.073 1.689-.073 4.948 0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98 1.281.058 1.689.072 4.948.072 3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98-1.281-.059-1.69-.073-4.949-.073zm0 5.838c-3.403 0-6.162 2.759-6.162 6.162s2.759 6.163 6.162 6.163 6.162-2.759 6.162-6.163c0-3.403-2.759-6.162-6.162-6.162zm0 10.162c-2.209 0-4-1.79-4-4 0-2.209 1.791-4 4-4s4 1.791 4 4c0 2.21-1.791 4-4 4zm6.406-11.845c-.796 0-1.441.645-1.441 1.44s.645 1.44 1.441 1.44c.795 0 1.439-.645 1.439-1.44s-.644-1.44-1.439-1.44z"/></svg>
            </a>
            <a href="https://www.linkedin.com/in/rafa-da-silva-cookinup/" target="_blank" rel="noopener noreferrer" title="LinkedIn" className="text-gray-400 hover:text-symbio-red transition-colors">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><path d="M20.447 20.452h-3.554v-5.569c0-1.328-.027-3.037-1.852-3.037-1.853 0-2.136 1.445-2.136 2.939v5.667H9.351V9h3.414v1.561h.046c.477-.9 1.637-1.85 3.37-1.85 3.601 0 4.267 2.37 4.267 5.455v6.286zM5.337 7.433c-1.144 0-2.063-.926-2.063-2.065 0-1.138.92-2.063 2.063-2.063 1.14 0 2.064.925 2.064 2.063 0 1.139-.925 2.065-2.064 2.065zm1.782 13.019H3.555V9h3.564v11.452zM22.225 0H1.771C.792 0 0 .774 0 1.729v20.542C0 23.227.792 24 1.771 24h20.451C23.2 24 24 23.227 24 22.271V1.729C24 .774 23.2 0 22.222 0h.003z"/></svg>
            </a>
            <a href="https://www.youtube.com/@cookinupgastroturras" target="_blank" rel="noopener noreferrer" title="YouTube" className="text-gray-400 hover:text-symbio-red transition-colors">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><path d="M23.495 6.205a3.007 3.007 0 0 0-2.088-2.088c-1.87-.501-9.396-.501-9.396-.501s-7.507-.01-9.396.501A3.007 3.007 0 0 0 .527 6.205a31.247 31.247 0 0 0-.522 5.805 31.247 31.247 0 0 0 .522 5.783 3.007 3.007 0 0 0 2.088 2.088c1.868.502 9.396.502 9.396.502s7.506 0 9.396-.502a3.007 3.007 0 0 0 2.088-2.088 31.247 31.247 0 0 0 .5-5.783 31.247 31.247 0 0 0-.5-5.805zM9.609 15.601V8.408l6.264 3.602z"/></svg>
            </a>
            <a href="https://www.facebook.com/CookinUpServices" target="_blank" rel="noopener noreferrer" title="Facebook" className="text-gray-400 hover:text-symbio-red transition-colors">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/></svg>
            </a>
            <a href="https://x.com/CookingUp" target="_blank" rel="noopener noreferrer" title="X (Twitter)" className="text-gray-400 hover:text-symbio-red transition-colors">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"/></svg>
            </a>
            <a href="mailto:admin@cookinup.es" title="Email: admin@cookinup.es" className="text-gray-400 hover:text-symbio-red transition-colors">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round"><rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/></svg>
            </a>
          </div>
          <p className="text-center text-xs text-gray-400 mt-1">© 2026 CookinUp · SYMBIO v1.0</p>
        </div>
      </div>
    </div>
  )
}
