import { useEffect, useState } from 'react'
import { useNavigate } from 'react-router-dom'
import PropertyCard from '../components/PropertyCard/PropertyCard'
import PageBackdrop from '../components/PageBackdrop/PageBackdrop'
import { fetchAdvertisements } from '../services/advertisementService'
import { toCardProps } from '../utils/listingFormat'
import { ApiError } from '../services/api'
import styles from './ListingPage.module.css'

/**
 * Vitrine das páginas Comprar, Alugar e Serviços. As três diferem apenas pelo
 * filtro enviado à API e pelos textos, então compartilham este componente.
 */
export default function ListingPage({ title, subtitle, type, businessType, emptyMessage }) {
  const [items, setItems] = useState([])
  const [status, setStatus] = useState('loading') // 'loading' | 'ready' | 'error'
  const [error, setError] = useState('')
  const navigate = useNavigate()

  useEffect(() => {
    let active = true

    setStatus('loading')
    setError('')

    fetchAdvertisements({ type, businessType })
      .then((response) => {
        if (!active) return

        setItems((response?.data ?? []).map(toCardProps))
        setStatus('ready')
      })
      .catch((caught) => {
        if (!active) return

        setError(caught instanceof ApiError ? caught.message : 'Não foi possível carregar os anúncios.')
        setStatus('error')
      })

    return () => {
      active = false
    }
  }, [type, businessType])

  return (
    <section className={styles.page}>
      <PageBackdrop />

      <div className="container">
        <header className={styles.header}>
          <h1 className={styles.title}>{title}</h1>
          <p className={styles.subtitle}>{subtitle}</p>
          {status === 'ready' && (
            <p className={styles.count}>
              {items.length} {items.length === 1 ? 'anúncio encontrado' : 'anúncios encontrados'}
            </p>
          )}
        </header>

        {status === 'loading' && <p className={styles.state}>Carregando anúncios...</p>}

        {status === 'error' && (
          <p className={`${styles.state} ${styles.stateError}`} role="alert">
            {error}
          </p>
        )}

        {status === 'ready' && items.length === 0 && <p className={styles.state}>{emptyMessage}</p>}

        {status === 'ready' && items.length > 0 && (
          <div className={styles.grid}>
            {items.map((item, index) => (
              <div
                className={styles.cardSlot}
                key={item.id}
                // A cascata é calculada por item e tem teto: com 20 anúncios,
                // um atraso fixo por índice faria o último aparecer tarde demais.
                style={{ '--delay': `${Math.min(index * 45, 500)}ms` }}
              >
                <PropertyCard
                  property={item}
                  onViewDetails={(id) => navigate(`/anuncio/${id}`)}
                />
              </div>
            ))}
          </div>
        )}
      </div>
    </section>
  )
}
