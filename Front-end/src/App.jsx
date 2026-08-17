import { useState } from 'react'
import { BrowserRouter, Route, Routes, useNavigate } from 'react-router-dom'
import Header from './components/Header/Header'
import LoginModal from './components/Modal/LoginModal'
import RegisterModal from './components/Modal/RegisterModal'
import HomePage from './pages/HomePage'
import ListingPage from './pages/ListingPage'
import CreateAdPage from './pages/CreateAdPage'
import MyAdsPage from './pages/MyAdsPage'
import EditAdPage from './pages/EditAdPage'
import AdDetailsPage from './pages/AdDetailsPage'
import PageTransition from './components/PageTransition/PageTransition'

/**
 * O modal de autenticação é acionado pelo cabeçalho, que aparece em todas as
 * rotas, então seu estado vive acima do roteador de páginas.
 */
/** Destinos do menu da conta; as telas sem rota ainda não existem. */
const ACCOUNT_ROUTES = { anuncios: '/anuncios' }

function AppShell() {
  const [activeModal, setActiveModal] = useState(null) // 'login' | 'register' | null
  const navigate = useNavigate()

  function handleAccountNavigate(section) {
    const route = ACCOUNT_ROUTES[section]

    if (route) {
      navigate(route)
      return
    }

    console.info('[conta] navegação pendente de rota:', section)
  }

  return (
    <>
      <Header
        onLoginClick={() => setActiveModal('login')}
        onRegisterClick={() => setActiveModal('register')}
        onAccountNavigate={handleAccountNavigate}
      />

      <main>
        <PageTransition>
          <Routes>
          <Route path="/" element={<HomePage onAuthRequired={() => setActiveModal('login')} />} />

          <Route
            path="/comprar"
            element={
              <ListingPage
                title="Imóveis à venda"
                subtitle="Encontre o imóvel ideal para comprar"
                type="Property"
                businessType="Sale"
                emptyMessage="Ainda não há imóveis à venda anunciados."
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
              />
            }
          />

          <Route
            path="/anunciar"
            element={<CreateAdPage onAuthRequired={() => setActiveModal('login')} />}
          />

          {/* Detalhe público de um anúncio; no singular, para não colidir com
              /anuncios, que é a área do dono. */}
          <Route
            path="/anuncio/:id"
            element={<AdDetailsPage onAuthRequired={() => setActiveModal('login')} />}
          />

          <Route
            path="/anuncios"
            element={<MyAdsPage onAuthRequired={() => setActiveModal('login')} />}
          />

          <Route
            path="/anuncios/:id/editar"
            element={<EditAdPage onAuthRequired={() => setActiveModal('login')} />}
          />
          </Routes>
        </PageTransition>
      </main>

      {activeModal === 'login' && (
        <LoginModal
          onClose={() => setActiveModal(null)}
          onSwitchToRegister={() => setActiveModal('register')}
        />
      )}

      {activeModal === 'register' && (
        <RegisterModal
          onClose={() => setActiveModal(null)}
          onSwitchToLogin={() => setActiveModal('login')}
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
