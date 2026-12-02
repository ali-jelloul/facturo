import { useCallback, useEffect, useState } from 'react'
import { api, getToken, setToken } from './api.js'
import Login from './pages/Login.jsx'
import Register from './pages/Register.jsx'
import Dashboard from './pages/Dashboard.jsx'
import Clients from './pages/Clients.jsx'
import Produits from './pages/Produits.jsx'
import Documents from './pages/Documents.jsx'
import DocumentForm from './pages/DocumentForm.jsx'
import DocumentDetail from './pages/DocumentDetail.jsx'
import Settings from './pages/Settings.jsx'

const NAV = [
  { page: 'dashboard', label: 'Tableau de bord' },
  { page: 'documents', label: 'Documents' },
  { page: 'clients', label: 'Clients' },
  { page: 'produits', label: 'Produits' },
  { page: 'settings', label: 'Paramètres' },
]

export default function App() {
  const [user, setUser] = useState(null)
  const [company, setCompany] = useState(null)
  const [authView, setAuthView] = useState('login') // 'login' | 'register'
  const [route, setRoute] = useState({ page: 'dashboard', params: {} })
  const [checking, setChecking] = useState(true)
  const [menuOpen, setMenuOpen] = useState(false)

  useEffect(() => {
    if (!getToken()) {
      setChecking(false)
      return
    }
    api.auth
      .me()
      .then((data) => {
        setUser(data.user)
        setCompany(data.company)
      })
      .catch(() => setToken(null))
      .finally(() => setChecking(false))
  }, [])

  const handleAuth = useCallback((authedUser, authedCompany) => {
    setUser(authedUser)
    setCompany(authedCompany)
    setRoute({ page: 'dashboard', params: {} })
  }, [])

  const navigate = useCallback((page, params = {}) => {
    setRoute({ page, params })
    setMenuOpen(false)
    window.scrollTo(0, 0)
  }, [])

  async function handleLogout() {
    try {
      await api.auth.logout()
    } catch {
      /* le jeton local est supprimé dans tous les cas */
    }
    setToken(null)
    setUser(null)
    setCompany(null)
    setRoute({ page: 'dashboard', params: {} })
    setAuthView('login')
  }

  if (checking) return <p className="loading loading--full">Chargement de Facturo…</p>

  if (!user) {
    return authView === 'register' ? (
      <Register onAuth={handleAuth} goLogin={() => setAuthView('login')} />
    ) : (
      <Login onAuth={handleAuth} goRegister={() => setAuthView('register')} />
    )
  }

  const { page, params } = route

  return (
    <div className="app">
      <header className="topbar">
        <button type="button" className="menu-toggle" onClick={() => setMenuOpen((v) => !v)} aria-label="Menu">
          ☰
        </button>
        <span className="logo">Facturo</span>
        <span className="topbar__company">{company?.raison_sociale || ''}</span>
        <span className="topbar__user">{user.name}</span>
        <button type="button" className="btn btn-small" onClick={handleLogout}>
          Déconnexion
        </button>
      </header>

      <div className="layout">
        <nav className={`sidebar ${menuOpen ? 'sidebar--open' : ''}`}>
          {NAV.map((item) => (
            <button
              key={item.page}
              type="button"
              className={`sidebar__link ${page === item.page || (item.page === 'documents' && page.startsWith('document')) ? 'sidebar__link--active' : ''}`}
              onClick={() => navigate(item.page)}
            >
              {item.label}
            </button>
          ))}
          <button type="button" className="sidebar__link sidebar__link--cta" onClick={() => navigate('document-new')}>
            + Nouveau document
          </button>
        </nav>

        <main className="content">
          {page === 'dashboard' && <Dashboard navigate={navigate} />}
          {page === 'documents' && <Documents navigate={navigate} initialType={params.type || ''} />}
          {page === 'clients' && <Clients />}
          {page === 'produits' && <Produits />}
          {page === 'document-new' && <DocumentForm navigate={navigate} />}
          {page === 'document-edit' && <DocumentForm documentId={params.id} navigate={navigate} />}
          {page === 'document-detail' && <DocumentDetail documentId={params.id} navigate={navigate} company={company} />}
          {page === 'settings' && <Settings company={company} onCompanyUpdated={setCompany} />}
        </main>
      </div>
    </div>
  )
}
