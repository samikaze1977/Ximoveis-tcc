import { useState } from 'react'
import Header from './components/Header/Header'
import Hero from './components/Hero/Hero'
import PropertySection from './components/PropertySection/PropertySection'
import ServicesSection from './components/ServicesSection/ServicesSection'
import CTABanner from './components/CTABanner/CTABanner'
import LoginModal from './components/Modal/LoginModal'
import RegisterModal from './components/Modal/RegisterModal'
import PropertyDetails from './components/PropertyDetails/PropertyDetails'
import AdminPlaceholder from './components/AdminPlaceholder/AdminPlaceholder'
import { useAuth } from './context/AuthContext'
import { FEATURED_PROPERTIES, RECOMMENDED_PROPERTIES } from './data/properties'
import styles from './App.module.css'

const ALL_PROPERTIES = [...FEATURED_PROPERTIES, ...RECOMMENDED_PROPERTIES]

export default function App() {
  const { isAdmin } = useAuth()
  const [activeModal, setActiveModal] = useState(null) // 'login' | 'register' | null
  const [selectedPropertyId, setSelectedPropertyId] = useState(null)

  const selectedProperty = selectedPropertyId
    ? ALL_PROPERTIES.find((property) => property.id === selectedPropertyId)
    : null

  function handleViewDetails(propertyId) {
    setSelectedPropertyId(propertyId)
    window.scrollTo({ top: 0, behavior: 'smooth' })
  }

  function handleBackToList() {
    setSelectedPropertyId(null)
  }

  function handleLogoClick() {
    setSelectedPropertyId(null)
    window.scrollTo({ top: 0, behavior: 'smooth' })
  }

  if (isAdmin) {
    return (
      <>
        <Header onLogoClick={handleLogoClick} />
        <AdminPlaceholder />
      </>
    )
  }

  return (
    <>
      <Header
        onLoginClick={() => setActiveModal('login')}
        onRegisterClick={() => setActiveModal('register')}
        onLogoClick={handleLogoClick}
      />

      <main>
        {selectedProperty ? (
          <PropertyDetails
            property={selectedProperty}
            onBack={handleBackToList}
            onAuthRequired={() => setActiveModal('login')}
          />
        ) : (
          <>
            <Hero />

            <div className={styles.sectionsWrapper}>
              <PropertySection
                title="Imóveis em Destaque"
                subtitle="Seleção especial de propriedades premium"
                properties={FEATURED_PROPERTIES}
                columns={3}
                showCount
                showViewAllButton
                onViewDetails={handleViewDetails}
              />

              <PropertySection
                title="Recomendados para você"
                subtitle="Baseado nas suas buscas recentes"
                properties={RECOMMENDED_PROPERTIES}
                columns={4}
                onViewDetails={handleViewDetails}
              />

              <ServicesSection />
            </div>

            <CTABanner />
          </>
        )}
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
