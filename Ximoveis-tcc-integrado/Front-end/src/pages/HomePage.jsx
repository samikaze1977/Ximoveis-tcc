import { useEffect, useState } from 'react'
import { useNavigate } from 'react-router-dom'
import Hero from '../components/Hero/Hero'
import PropertySection from '../components/PropertySection/PropertySection'
import ServicesSection from '../components/ServicesSection/ServicesSection'
import CTABanner from '../components/CTABanner/CTABanner'
import { useAuth } from '../context/AuthContext'
import { fetchAdvertisements } from '../services/advertisementService'
import { toCardProps } from '../utils/listingFormat'
import styles from '../App.module.css'

/*
 * As consultas moram fora do componente para terem identidade estável: são a
 * dependência do efeito de busca, e um objeto novo a cada render viraria uma
 * requisição por render.
 */
const SALE_QUERY = { type: 'Property', business_type: 'Sale', per_page: 6 }
const RENT_QUERY = { type: 'Property', business_type: 'Rent', per_page: 4 }

/** Os primeiros anúncios de uma vitrine, mais o total da busca inteira. */
function useShowcase(query, token) {
  const [state, setState] = useState({ items: [], total: 0, status: 'loading' })

  useEffect(() => {
    let active = true

    setState((current) => ({ ...current, status: 'loading' }))

    fetchAdvertisements(query, token)
      .then((response) => {
        if (!active) return

        setState({
          items: (response?.data ?? []).map(toCardProps),
          total: response?.meta?.total ?? response?.data?.length ?? 0,
          status: 'ready',
        })
      })
      .catch(() => {
        if (active) setState({ items: [], total: 0, status: 'error' })
      })

    return () => {
      active = false
    }
  }, [query, token])

  return state
}

/**
 * Tela inicial. As vitrines exibiam dez imóveis de exemplo que não existiam no
 * banco; agora mostram os anúncios reais mais recentes.
 *
 * "Recomendados para você — baseado nas suas buscas recentes" prometia um
 * motor de recomendação que o sistema não tem, e deu lugar aos aluguéis
 * recentes. O "Ver detalhes" leva à mesma página de detalhe das vitrines.
 */
export default function HomePage({ onAuthRequired }) {
  const { accessToken } = useAuth()
  const navigate = useNavigate()

  const forSale = useShowcase(SALE_QUERY, accessToken)
  const forRent = useShowcase(RENT_QUERY, accessToken)

  const openDetails = (id) => navigate(`/anuncio/${id}`)

  return (
    <>
      <Hero onAuthRequired={onAuthRequired} />

      <div className={styles.sectionsWrapper}>
        <PropertySection
          title="Imóveis em Destaque"
          subtitle="Os anúncios de venda mais recentes"
          properties={forSale.items}
          status={forSale.status}
          totalCount={forSale.total}
          columns={3}
          showCount
          viewAllTo="/comprar"
          viewAllLabel="Ver todos os imóveis à venda"
          onViewDetails={openDetails}
          onAuthRequired={onAuthRequired}
        />

        <PropertySection
          title="Para alugar"
          subtitle="Os aluguéis anunciados mais recentemente"
          properties={forRent.items}
          status={forRent.status}
          columns={4}
          viewAllTo="/alugar"
          viewAllLabel="Ver todos os aluguéis"
          onViewDetails={openDetails}
          onAuthRequired={onAuthRequired}
        />

        <ServicesSection />
      </div>

      <CTABanner />
    </>
  )
}
