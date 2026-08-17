import { useEffect, useState } from 'react'
import { useNavigate, useParams } from 'react-router-dom'
import PropertyDetails from '../components/PropertyDetails/PropertyDetails'
import { useAuth } from '../context/AuthContext'
import { fetchAdvertisement } from '../services/advertisementService'
import { ApiError } from '../services/api'
import { toDetailProps } from '../utils/listingFormat'
import styles from './AdDetailsPage.module.css'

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
  const [status, setStatus] = useState('loading') // 'loading' | 'ready' | 'error'
  const [error, setError] = useState('')

  useEffect(() => {
    let active = true

    setStatus('loading')

    // O token é opcional: sem ele a API omite o contato do anunciante.
    fetchAdvertisement(id, accessToken)
      .then((response) => {
        if (!active) return

        setAdvertisement(toDetailProps(response?.data ?? response))
        setStatus('ready')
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
    <PropertyDetails
      property={advertisement}
      onBack={handleBack}
      onAuthRequired={onAuthRequired}
    />
  )
}
