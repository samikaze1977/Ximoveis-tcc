import { useState } from 'react'
import { ArrowLeftIcon, HeartIcon, ShieldIcon, TrashIcon, MapPinIcon } from '../icons/Icons'
import { useAuth } from '../../context/AuthContext'
import ImageGallery from './ImageGallery'
import PropertySpecs from './PropertySpecs'
import Model3DPlaceholder from './Model3DPlaceholder'
import StreetViewPlaceholder from './StreetViewPlaceholder'
import OwnerContactCard from './OwnerContactCard'
import ReportDialog from './ReportDialog'
import DeleteConfirmDialog from './DeleteConfirmDialog'
import styles from './PropertyDetails.module.css'

const TYPE_LABELS = {
  venda: 'Venda',
  aluguel: 'Aluguel',
}

export default function PropertyDetails({ property, onBack, onDelete, onAuthRequired }) {
  const { isAuthenticated, isAdmin } = useAuth()
  const [isFavorite, setIsFavorite] = useState(false)
  const [isReportOpen, setIsReportOpen] = useState(false)
  const [isDeleteConfirmOpen, setIsDeleteConfirmOpen] = useState(false)

  const { type, price, title, description, address, owner, bedrooms, bathrooms, area, images, image, location } =
    property

  function handleFavoriteClick() {
    if (!isAuthenticated) {
      onAuthRequired?.()
      return
    }

    setIsFavorite((prev) => !prev)
    // TODO: integrar com API (persistir favorito na conta do usuário)
  }

  function handleReportClick() {
    if (!isAuthenticated) {
      onAuthRequired?.()
      return
    }

    setIsReportOpen(true)
  }

  return (
    <>
      <section className={styles.header}>
        <div className="container">
          <div className={styles.headerTop}>
            <button type="button" className={styles.backButton} onClick={onBack}>
              <ArrowLeftIcon className={styles.backIcon} />
              Voltar
            </button>

            <div className={styles.headerActions}>
              {!isAdmin && (
                <button
                  type="button"
                  className={`${styles.actionButton} ${isFavorite ? styles.actionButtonActive : ''}`}
                  aria-pressed={isFavorite}
                  onClick={handleFavoriteClick}
                >
                  <HeartIcon className={styles.actionIcon} fill={isFavorite ? 'currentColor' : 'none'} />
                  {isFavorite ? 'Favoritado' : 'Favoritar'}
                </button>
              )}

              <button
                type="button"
                className={`${styles.actionButton} ${styles.actionButtonReport}`}
                onClick={handleReportClick}
              >
                <ShieldIcon className={styles.actionIcon} />
                Denunciar Anúncio
              </button>

              {onDelete && (
                <button
                  type="button"
                  className={`${styles.actionButton} ${styles.actionButtonDelete}`}
                  onClick={() => setIsDeleteConfirmOpen(true)}
                >
                  <TrashIcon className={styles.actionIcon} />
                  Excluir Anúncio
                </button>
              )}
            </div>
          </div>

          <div className={styles.badgeRow}>
            <span
              className={`${styles.typeBadge} ${type === 'aluguel' ? styles.typeBadgeAluguel : styles.typeBadgeVenda}`}
            >
              {TYPE_LABELS[type]}
            </span>
          </div>

          <h1 className={styles.title}>{title}</h1>
          <span className={styles.address}>
            <MapPinIcon className={styles.addressIcon} />
            {address
              ? `${address.street}, ${address.number} — ${address.neighborhood}, ${address.city}/${address.state}`
              : location}
          </span>
        </div>
      </section>

      <section className={styles.content}>
        <div className="container">
          <div className={styles.grid}>
            <div className={styles.mainColumn}>
              <ImageGallery images={images && images.length > 0 ? images : [image]} alt={title} />

              <div className={styles.sectionCard}>
                <h2 className={styles.sectionTitle}>Descrição</h2>
                <p className={styles.description}>{description}</p>
              </div>

              <PropertySpecs bedrooms={bedrooms} bathrooms={bathrooms} area={area} />
              <Model3DPlaceholder />
              {address && <StreetViewPlaceholder address={address} />}
            </div>

            <div className={styles.sidebar}>
              <OwnerContactCard price={price} owner={owner} />
            </div>
          </div>
        </div>
      </section>

      {isReportOpen && <ReportDialog property={property} onClose={() => setIsReportOpen(false)} />}

      {isDeleteConfirmOpen && (
        <DeleteConfirmDialog
          onCancel={() => setIsDeleteConfirmOpen(false)}
          onConfirm={() => {
            setIsDeleteConfirmOpen(false)
            onDelete?.()
          }}
        />
      )}
    </>
  )
}
