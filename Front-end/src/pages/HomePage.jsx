import { useState } from 'react'
import Hero from '../components/Hero/Hero'
import PropertySection from '../components/PropertySection/PropertySection'
import ServicesSection from '../components/ServicesSection/ServicesSection'
import CTABanner from '../components/CTABanner/CTABanner'
import PropertyDetails from '../components/PropertyDetails/PropertyDetails'
import { FEATURED_PROPERTIES, RECOMMENDED_PROPERTIES } from '../data/properties'
import styles from '../App.module.css'

const ALL_PROPERTIES = [...FEATURED_PROPERTIES, ...RECOMMENDED_PROPERTIES]

export default function HomePage({ onAuthRequired }) {
  const [selectedPropertyId, setSelectedPropertyId] = useState(null)

  const selectedProperty = selectedPropertyId
    ? ALL_PROPERTIES.find((property) => property.id === selectedPropertyId)
    : null

  function handleViewDetails(propertyId) {
    setSelectedPropertyId(propertyId)
    window.scrollTo({ top: 0, behavior: 'smooth' })
  }

  if (selectedProperty) {
    return (
      <PropertyDetails
        property={selectedProperty}
        onBack={() => setSelectedPropertyId(null)}
        onAuthRequired={onAuthRequired}
      />
    )
  }

  return (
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
  )
}
