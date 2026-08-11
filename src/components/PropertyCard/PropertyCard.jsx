import { useState } from 'react'
import {
  HeartIcon,
  BedIcon,
  BathIcon,
  AreaIcon,
  MapPinIcon,
  ArrowRightIcon,
} from '../icons/Icons'
import styles from './PropertyCard.module.css'

const TYPE_LABELS = {
  venda: 'Venda',
  aluguel: 'Aluguel',
}

export default function PropertyCard({ property, onViewDetails }) {
  const [isFavorite, setIsFavorite] = useState(false)
  const { type, price, title, bedrooms, bathrooms, area, location, image } = property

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
        <img className={styles.image} src={image} alt={title} loading="lazy" />

        <span
          className={`${styles.typeBadge} ${
            type === 'aluguel' ? styles.typeBadgeAluguel : styles.typeBadgeVenda
          }`}
        >
          {TYPE_LABELS[type]}
        </span>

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
          <span className={styles.metaItem}>
            <BedIcon className={styles.metaIcon} />
            {bedrooms} qts
          </span>
          <span className={styles.metaItem}>
            <BathIcon className={styles.metaIcon} />
            {bathrooms} ban
          </span>
          <span className={styles.metaItem}>
            <AreaIcon className={styles.metaIcon} />
            {area} m²
          </span>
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
