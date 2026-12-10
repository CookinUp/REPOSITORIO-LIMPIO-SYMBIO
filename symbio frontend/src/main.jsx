import React from 'react'
import ReactDOM from 'react-dom/client'
import { BrowserRouter } from 'react-router-dom'
import { Toaster } from 'react-hot-toast'
import App from './App'
import ErrorBoundary from './components/shared/ErrorBoundary'
import './styles/index.css'

document.title = window.location.hostname === 'dev.symbio.cookinup.es' ? 'DEV SYMBIO' : 'SYMBIO by CookinUp'
if ('serviceWorker' in navigator) window.addEventListener('load', () => navigator.serviceWorker.register('/sw.js').catch(() => {}))
ReactDOM.createRoot(document.getElementById('root')).render(
  <React.StrictMode>
    <BrowserRouter>
      <ErrorBoundary>
        <App />
      </ErrorBoundary>
      <Toaster position="top-right" toastOptions={{ duration: 4000, style: { background: '#1a1a1a', color: '#fff', borderRadius: '8px', fontSize: '14px' }, success: { iconTheme: { primary: '#c0392b', secondary: '#fff' } } }} />
    </BrowserRouter>
  </React.StrictMode>
)
