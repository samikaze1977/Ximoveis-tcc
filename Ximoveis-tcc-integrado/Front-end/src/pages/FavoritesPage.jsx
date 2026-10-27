import { useEffect, useState } from 'react'
import { Link, useNavigate } from 'react-router-dom'
import PropertyCard from '../components/PropertyCard/PropertyCard'
import PageBackdrop from '../components/PageBackdrop/PageBackdrop'
import { useAuth } from '../context/AuthContext'
import { useFavorites } from '../context/FavoritesContext'
import { fetchFavorites } from '../services/favoriteService'
import { ApiError } from '../services/api'
import { toCardProps } from '../utils/listingFormat'
import styles from './FavoritesPage.module.css'

/**
 * "Favoritos": os anúncios que a conta salvou, no mesmo card da vitrine.
 *
 * A lista é a fotografia do momento em que a página abriu, mas o que aparece
 * passa pelo estado atual dos favoritos: desfavoritar aqui tira o card na hora,
 * em vez de deixar na tela um anúncio que a conta acabou de soltar.
 */
export default function FavoritesPage({ onAuthRequired }) {
  const { isAuthenticated, accessToken } = useAuth()
  const { isFavorite } = useFavorites()
  const [items, setItems] = useState([])
  const [status, setStatus] = useState('loading') // 'loading' | 'ready' | 'error'
  const [error, setError] = useState('')
  const navigate = useNavigate()

  useEffect(() => {
    if (!isAuthenticated) onAuthRequired?.()
  }, [isAuthenticated, onAuthRequired])

  useEffect(() => {
    if (!accessToken) return undefined

    let active = true

    setStatus('loading')
    setError('')

    fetchFavorites(accessToken)
      .then((response) => {
        if (!active) return

        setItems((response?.data ?? []).map(toCardProps))
        setStatus('ready')
      })
      .catch((caught) => {
        if (!active) return

        setError(
          caught instanceof ApiError
            ? caught.message
            : 'Não foi possível carregar seus favoritos.',
        )
        setStatus('error')
      })

    return () => {
      active = false
    }
  }, [accessToken])

  if (!isAuthenticated) {
    return (
      <section className={styles.page}>
        <PageBackdrop />

        <div className="container">
          <h1 className={styles.title}>Favoritos</h1>
          <p className={styles.state}>Entre na sua conta para ver os anúncios que você salvou.</p>
        </div>
      </section>
    )
  }

  // Tudo que veio daqui já estava salvo, então o padrão é continuar visível
  // enquanto a lista da conta não termina de carregar.
  const visible = items.filter((item) => isFavorite(item.id, true))

  return (
    <section className={styles.page}>
      <PageBackdrop />

      <div className="container">
        <header className={styles.header}>
          <h1 className={styles.title}>Favoritos</h1>
          <p className={styles.subtitle}>
            {status === 'ready'
              ? `${visible.length} ${visible.length === 1 ? 'anúncio salvo' : 'anúncios salvos'}`
              : 'Os anúncios que você salvou'}
          </p>
        </header>

        {status === 'loading' && <p className={styles.state}>Carregando seus favoritos...</p>}

        {status === 'error' && (
          <p className={`${styles.state} ${styles.stateError}`} role="alert">
            {error}
          </p>
        )}

        {status === 'ready' && visible.length === 0 && (
          <div className={styles.empty}>
            <p className={styles.emptyText}>
              Você ainda não salvou nenhum anúncio. Toque no coração de um anúncio para guardá-lo
              aqui.
            </p>
            <Link className={styles.exploreButton} to="/comprar">
              Ver imóveis à venda
            </Link>
          </div>
        )}

        {status === 'ready' && visible.length > 0 && (
          <div className={styles.grid}>
            {visible.map((item, index) => (
              <div
                className={styles.cardSlot}
                key={item.id}
                // Mesma cascata das vitrines, com teto: sem ele o último card de
                // uma lista longa apareceria tarde demais.
                style={{ '--delay': `${Math.min(index * 45, 500)}ms` }}
              >
                <PropertyCard
                  property={item}
                  onViewDetails={(id) => navigate(`/anuncio/${id}`)}
                  onAuthRequired={onAuthRequired}
                />
              </div>
            ))}
          </div>
        )}
      </div>
    </section>
  )
}
