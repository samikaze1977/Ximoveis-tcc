import { useState } from 'react'
import {
  HeartIcon,
  BedIcon,
  BathIcon,
  AreaIcon,
  MapPinIcon,
  ArrowRightIcon,
  WrenchIcon,
  HomeIcon,
} from '../icons/Icons'
import { useAuth } from '../../context/AuthContext'
import { useFavorites } from '../../context/FavoritesContext'
import styles from './PropertyCard.module.css'

const TYPE_LABELS = {
  venda: 'Venda',
  aluguel: 'Aluguel',
  temporada: 'Temporada',
}

const BADGE_MODIFIERS = {
  venda: 'typeBadgeVenda',
  aluguel: 'typeBadgeAluguel',
  temporada: 'typeBadgeTemporada',
}

export default function PropertyCard({ property, onViewDetails, onAuthRequired }) {
  const { isAuthenticated, isAdmin } = useAuth()
  const { isFavorite, toggleFavorite } = useFavorites()
  // Foto que o navegador não conseguiu carregar (arquivo sumiu do disco) cai
  // no mesmo placeholder do anúncio sem foto.
  const [failedSrc, setFailedSrc] = useState(null)
  const { kind, type, price, title, bedrooms, bathrooms, area, location, image, category } = property

  // Serviço usa o mesmo card; só a faixa de métricas muda, porque não há
  // quartos nem área a mostrar.
  const isService = kind === 'service'
  const badgeLabel = isService ? 'Serviço' : TYPE_LABELS[type]
  const badgeModifier = isService ? styles.typeBadgeServico : styles[BADGE_MODIFIERS[type]]

  // Conta de administração não favorita — a mesma regra da página de detalhe;
  // sem ela o coração apareceria na vitrine e sumiria ao abrir o anúncio.
  const canFavorite = !isAdmin
  const favorite = canFavorite && isFavorite(property.id, property.isFavorited)

  function handleFavoriteClick() {
    // Favoritar exige conta; sem ela o clique abre o login em vez de sumir
    // com o anúncio salvo na primeira vez que a página recarregar.
    if (!isAuthenticated) {
      onAuthRequired?.()
      return
    }

    toggleFavorite(property.id)
  }

  function handleViewDetails(event) {
    event.preventDefault()
    onViewDetails?.(property.id)
  }

  return (
    <article className={styles.card}>
      <div className={styles.imageWrap}>
        {/* Anunciar sem foto é permitido: sem o placeholder o card mostraria o
            ícone de imagem quebrada com o título derramado por cima. */}
        {image && image !== failedSrc ? (
          <img
            className={styles.image}
            src={image}
            alt={title}
            loading="lazy"
            onError={() => setFailedSrc(image)}
          />
        ) : (
          <div className={styles.imagePlaceholder} aria-hidden="true">
            {isService ? <WrenchIcon /> : <HomeIcon />}
          </div>
        )}

        {badgeLabel && (
          <span className={`${styles.typeBadge} ${badgeModifier ?? styles.typeBadgeVenda}`}>
            {badgeLabel}
          </span>
        )}

        {canFavorite && (
          <button
            type="button"
            className={styles.favoriteButton}
            aria-label={favorite ? 'Remover dos favoritos' : 'Adicionar aos favoritos'}
            aria-pressed={favorite}
            onClick={handleFavoriteClick}
          >
            <HeartIcon
              className={`${styles.heartIcon} ${favorite ? styles.favoriteActive : ''}`}
              fill={favorite ? 'currentColor' : 'none'}
            />
          </button>
        )}
      </div>

      <div className={styles.content}>
        <p className={styles.price}>{price}</p>
        <h3 className={styles.title}>{title}</h3>

        <div className={styles.meta}>
          {isService ? (
            <span className={styles.metaItem}>
              <WrenchIcon className={styles.metaIcon} />
              {category}
            </span>
          ) : (
            <>
              <span className={styles.metaItem}>
                <BedIcon className={styles.metaIcon} />
                {bedrooms} qts
              </span>
              <span className={styles.metaItem}>
                <BathIcon className={styles.metaIcon} />
                {bathrooms} ban
              </span>
              {/* Área é opcional no anúncio; sem o teste sobraria um " m²" solto */}
              {area != null && area !== '' && (
                <span className={styles.metaItem}>
                  <AreaIcon className={styles.metaIcon} />
                  {area} m²
                </span>
              )}
            </>
          )}
        </div>

        <hr className={styles.divider} />

        <div className={styles.footer}>
          <span className={styles.location}>
            <MapPinIcon className={styles.locationIcon} />
            {location}
          </span>
          <a className={styles.detailsLink} href="#" onClick={handleViewDetails}>
            Ver detalhes
            <ArrowRightIcon className={styles.detailsIcon} />
          </a>
        </div>
      </div>
    </article>
  )
}
