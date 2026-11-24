import { useEffect, useState } from 'react'
import { useNavigate, useParams } from 'react-router-dom'
import PropertyDetails from '../components/PropertyDetails/PropertyDetails'
import { RecommendedProperties, RecommendedServices } from '../components/Recommendations/Recommendations'
import { useAuth } from '../context/AuthContext'
import { fetchAdvertisement, fetchRecommendations } from '../services/advertisementService'
import { ApiError } from '../services/api'
import { toCardProps, toDetailProps } from '../utils/listingFormat'
import { recordEvent } from '../utils/searchHistoryStorage'
import { cityOf } from '../utils/searchProfile'
import styles from './AdDetailsPage.module.css'

const NO_RECOMMENDATIONS = { properties: [], services: [] }

/**
 * Página de detalhe de um anúncio, aberta pelo "Ver detalhes" das vitrines.
 *
 * Reaproveita o mesmo PropertyDetails da tela inicial: a apresentação é a
 * mesma, muda só a origem dos dados — aqui vêm da API, lá dos exemplos.
 */
export default function AdDetailsPage({ onAuthRequired }) {
  const { id } = useParams()
  const { accessToken } = useAuth()
  const navigate = useNavigate()

  const [advertisement, setAdvertisement] = useState(null)
  const [recommendations, setRecommendations] = useState(NO_RECOMMENDATIONS)
  const [status, setStatus] = useState('loading') // 'loading' | 'ready' | 'error'
  const [error, setError] = useState('')

  useEffect(() => {
    let active = true

    setStatus('loading')

    // O token é opcional: sem ele a API omite o contato do anunciante.
    fetchAdvertisement(id, accessToken)
      .then((response) => {
        if (!active) return

        const raw = response?.data ?? response

        setAdvertisement(toDetailProps(raw))
        setStatus('ready')

        // Abrir um imóvel é sinal de interesse: molda as recomendações do mapa.
        if (raw?.kind === 'property') {
          recordEvent({
            kind: 'view',
            city: cityOf(raw.location),
            property_type: raw.property_type ?? '',
            tab: raw.business_type === 'Rent' ? 'alugar' : 'comprar',
            price: Number(raw.price) || 0,
          })
        }
      })
      .catch((caught) => {
        if (!active) return

        setError(
          caught instanceof ApiError && caught.status === 404
            ? 'Anúncio não encontrado.'
            : 'Não foi possível carregar o anúncio.',
        )
        setStatus('error')
      })

    return () => {
      active = false
    }
  }, [id, accessToken])

  // Recomendações são um complemento: falhar aqui não pode derrubar o anúncio.
  useEffect(() => {
    let active = true

    setRecommendations(NO_RECOMMENDATIONS)

    fetchRecommendations(id, accessToken)
      .then((response) => {
        if (!active) return

        setRecommendations({
          properties: (response?.properties ?? []).map(toCardProps),
          services: (response?.services ?? []).map(toCardProps),
        })
      })
      .catch(() => {})

    return () => {
      active = false
    }
  }, [id, accessToken])

  // Voltar para a vitrine de onde veio, quando houver histórico.
  function handleBack() {
    if (window.history.length > 1) {
      navigate(-1)
      return
    }

    navigate('/')
  }

  if (status !== 'ready') {
    return (
      <section className={styles.page}>
        <div className="container">
          <button type="button" className={styles.back} onClick={handleBack}>
            ← Voltar
          </button>
          <p
            className={`${styles.state} ${status === 'error' ? styles.stateError : ''}`}
            role={status === 'error' ? 'alert' : undefined}
          >
            {status === 'error' ? error : 'Carregando anúncio...'}
          </p>
        </div>
      </section>
    )
  }

  return (
    <>
      <PropertyDetails
        property={advertisement}
        onBack={handleBack}
        onAuthRequired={onAuthRequired}
        sidebarExtra={<RecommendedServices items={recommendations.services} />}
      />
      <RecommendedProperties items={recommendations.properties} onAuthRequired={onAuthRequired} />
    </>
  )
}
