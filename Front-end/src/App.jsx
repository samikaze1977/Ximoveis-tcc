import { useState } from 'react'
import { BrowserRouter, Route, Routes } from 'react-router-dom'
import Header from './components/Header/Header'
import LoginModal from './components/Modal/LoginModal'
import RegisterModal from './components/Modal/RegisterModal'
import HomePage from './pages/HomePage'
import ListingPage from './pages/ListingPage'

/**
 * O modal de autenticação é acionado pelo cabeçalho, que aparece em todas as
 * rotas, então seu estado vive acima do roteador de páginas.
 */
function AppShell() {
  const [activeModal, setActiveModal] = useState(null) // 'login' | 'register' | null

  /**
   * Destinos do menu da conta: 'perfil' | 'anuncios' | 'favoritos' | 'dashboard'.
   * As telas ainda não existem; é aqui que elas entram quando existirem.
   */
  function handleAccountNavigate(section) {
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
        </Routes>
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
