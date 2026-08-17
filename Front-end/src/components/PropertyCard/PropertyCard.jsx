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

export default function PropertyCard({ property, onViewDetails }) {
  const [isFavorite, setIsFavorite] = useState(false)
  const { kind, type, price, title, bedrooms, bathrooms, area, location, image, category } = property

  // Serviço usa o mesmo card; só a faixa de métricas muda, porque não há
  // quartos nem área a mostrar.
  const isService = kind === 'service'
  const badgeLabel = isService ? 'Serviço' : TYPE_LABELS[type]
  const badgeModifier = isService ? styles.typeBadgeServico : styles[BADGE_MODIFIERS[type]]

  function toggleFavorite() {
    setIsFavorite((prev) => !prev)
    // TODO: integrar com API (persistir favorito na conta do usuário)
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
        {image ? (
          <img className={styles.image} src={image} alt={title} loading="lazy" />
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

        <button
          type="button"
          className={styles.favoriteButton}
          aria-label={isFavorite ? 'Remover dos favoritos' : 'Adicionar aos favoritos'}
          aria-pressed={isFavorite}
          onClick={toggleFavorite}
        >
          <HeartIcon
            className={`${styles.heartIcon} ${isFavorite ? styles.favoriteActive : ''}`}
            fill={isFavorite ? 'currentColor' : 'none'}
          />
        </button>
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
