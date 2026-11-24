import { useCallback, useEffect, useState } from 'react'
import { useAuth } from './context/AuthContext'
import { SESSION_EXPIRED_MESSAGE } from './utils/sessionExpiry'
import { BrowserRouter, Route, Routes, useNavigate } from 'react-router-dom'
import Header from './components/Header/Header'
import EmailVerifiedNotice from './components/EmailVerification/EmailVerifiedNotice'
import VerifyEmailModal from './components/EmailVerification/VerifyEmailModal'
import Footer from './components/Footer/Footer'
import LoginModal from './components/Modal/LoginModal'
import RegisterModal from './components/Modal/RegisterModal'
import HomePage from './pages/HomePage'
import ListingPage from './pages/ListingPage'
import CreateAdPage from './pages/CreateAdPage'
import MyAdsPage from './pages/MyAdsPage'
import EditAdPage from './pages/EditAdPage'
import AdDetailsPage from './pages/AdDetailsPage'
import FavoritesPage from './pages/FavoritesPage'
import ProfilePage from './pages/ProfilePage'
import AISearchPage from './pages/AISearchPage'
import AdminPage from './pages/AdminPage'
import MapPage from './pages/MapPage'
import TermsPage from './pages/TermsPage'
import PageTransition from './components/PageTransition/PageTransition'

/**
 * O modal de autenticação é acionado pelo cabeçalho, que aparece em todas as
 * rotas, então seu estado vive acima do roteador de páginas.
 */
/** Destino de cada item do menu da conta (UserMenu). */
const ACCOUNT_ROUTES = {
  perfil: '/perfil',
  anuncios: '/anuncios',
  favoritos: '/favoritos',
  admin: '/admin',
}

function AppShell() {
  const [activeModal, setActiveModal] = useState(null) // 'login' | 'register' | 'verify-email' | null
  // Conta Google confirmada no modal de login que ainda não tem cadastro: o
  // modal de cadastro abre já com nome e e-mail, pedindo só CPF e telefone.
  const [googleRegistration, setGoogleRegistration] = useState(null)
  const navigate = useNavigate()

  // Identidade estável: as páginas protegidas a usam como dependência de
  // useEffect, e uma função nova a cada render reabria o modal ao fechá-lo.
  const openLogin = useCallback(() => setActiveModal('login'), [])

  // Sessão recusada pelo servidor (api.js -> AuthContext): abre o login com o
  // aviso, sem navegar. A página fica onde está, com o que já foi preenchido.
  const { sessionExpired, dismissSessionExpired } = useAuth()

  useEffect(() => {
    if (sessionExpired) setActiveModal('login')
  }, [sessionExpired])

  const closeModal = useCallback(() => {
    setActiveModal(null)
    setGoogleRegistration(null)
    dismissSessionExpired()
  }, [dismissSessionExpired])

  function handleAccountNavigate(section) {
    const route = ACCOUNT_ROUTES[section]

    if (route) navigate(route)
  }

  return (
    <>
      <Header
        onLoginClick={() => setActiveModal('login')}
        onRegisterClick={() => setActiveModal('register')}
        onAccountNavigate={handleAccountNavigate}
      />

      <EmailVerifiedNotice />

      <main>
        <PageTransition>

          <Routes>
          <Route path="/" element={<HomePage onAuthRequired={openLogin} />} />
          <Route path="/busca-ia" element={<AISearchPage onAuthRequired={openLogin} />} />

          <Route
            path="/comprar"
            element={
              <ListingPage
                title="Imóveis à venda"
                subtitle="Encontre o imóvel ideal para comprar"
                type="Property"
                businessType="Sale"
                emptyMessage="Ainda não há imóveis à venda anunciados."
                onAuthRequired={openLogin}
              />
            }
          />

          <Route
            path="/alugar"
            element={
              <ListingPage
                title="Imóveis para alugar"
                subtitle="Aluguéis disponíveis agora"
                type="Property"
                businessType="Rent"
                emptyMessage="Ainda não há imóveis para alugar anunciados."
                onAuthRequired={openLogin}
              />
            }
          />

          <Route
            path="/servicos"
            element={
              <ListingPage
                title="Serviços"
                subtitle="Profissionais para cuidar do seu imóvel"
                type="Service"
                emptyMessage="Ainda não há serviços anunciados."
                onAuthRequired={openLogin}
              />
            }
          />

          <Route path="/mapa" element={<MapPage onAuthRequired={openLogin} />} />
          <Route path="/termos" element={<TermsPage />} />

          <Route
            path="/anunciar"
            element={<CreateAdPage onAuthRequired={openLogin} />}
          />

          {/* Detalhe público de um anúncio; no singular, para não colidir com
              /anuncios, que é a área do dono. */}
          <Route
            path="/anuncio/:id"
            element={<AdDetailsPage onAuthRequired={openLogin} />}
          />

          <Route
            path="/anuncios"
            element={<MyAdsPage onAuthRequired={openLogin} />}
          />

          <Route
            path="/favoritos"
            element={<FavoritesPage onAuthRequired={openLogin} />}
          />

          <Route
            path="/perfil"
            element={<ProfilePage onAuthRequired={openLogin} />}
          />

          <Route
            path="/admin"
            element={<AdminPage onAuthRequired={openLogin} />}
          />

          <Route
            path="/anuncios/:id/editar"
            element={<EditAdPage onAuthRequired={openLogin} />}
          />
          </Routes>
        </PageTransition>
      </main>

      <Footer />

      {activeModal === 'login' && (
        <LoginModal
          notice={sessionExpired ? SESSION_EXPIRED_MESSAGE : ''}
          onClose={closeModal}
          onSwitchToRegister={() => {
            // o aviso de sessão expirada é só do login; não volta ao alternar de tela
            dismissSessionExpired()
            setGoogleRegistration(null)
            setActiveModal('register')
          }}
          onGoogleRegistration={(account) => {
            dismissSessionExpired()
            setGoogleRegistration(account)
            setActiveModal('register')
          }}
        />
      )}

      {activeModal === 'verify-email' && <VerifyEmailModal onClose={closeModal} />}

      {activeModal === 'register' && (
        <RegisterModal
          google={googleRegistration}
          onClose={closeModal}
          onRegistered={() => setActiveModal('verify-email')}

          onSwitchToLogin={() => {
            setGoogleRegistration(null)
            setActiveModal('login')
          }}
        />

      )}
    </>
  )
}

export default function App() {
  return (
    <BrowserRouter>
      <AppShell />
    </BrowserRouter>
  )
}
