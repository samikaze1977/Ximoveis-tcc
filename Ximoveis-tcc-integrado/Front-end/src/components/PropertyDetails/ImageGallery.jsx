import { useState } from 'react'
import { ArrowLeftIcon, ArrowRightIcon, HomeIcon } from '../icons/Icons'
import styles from './ImageGallery.module.css'

export default function ImageGallery({ images, alt }) {
  const [currentIndex, setCurrentIndex] = useState(0)
  const [failedSrc, setFailedSrc] = useState(null)

  // Anúncio sem foto chega aqui como [null]; sem este filtro o <img> ficaria
  // sem origem, como o ícone de imagem quebrada.
  const photos = (images ?? []).filter(Boolean)

  // Se a lista encolher (outro anúncio), o índice não pode apontar para fora dela.
  const index = Math.min(currentIndex, Math.max(photos.length - 1, 0))
  const mainSrc = photos[index]

  function showPrevious() {
    setCurrentIndex(index === 0 ? photos.length - 1 : index - 1)
  }

  function showNext() {
    setCurrentIndex(index === photos.length - 1 ? 0 : index + 1)
  }

  return (
    <div className={styles.gallery}>
      <div className={styles.mainImageWrap}>
        {mainSrc && mainSrc !== failedSrc ? (
          <img
            className={styles.mainImage}
            src={mainSrc}
            alt={alt}
            onError={() => setFailedSrc(mainSrc)}
          />
        ) : (
          <div className={styles.placeholder} role="img" aria-label={`${alt}: sem foto disponível`}>
            <HomeIcon />
          </div>
        )}

        {photos.length > 1 && (
          <>
            <button
              type="button"
              className={`${styles.navButton} ${styles.navButtonLeft}`}
              aria-label="Foto anterior"
              onClick={showPrevious}
            >
              <ArrowLeftIcon className={styles.navIcon} />
            </button>
            <button
              type="button"
              className={`${styles.navButton} ${styles.navButtonRight}`}
              aria-label="Próxima foto"
              onClick={showNext}
            >
              <ArrowRightIcon className={styles.navIcon} />
            </button>
          </>
        )}
      </div>

      {photos.length > 1 && (
        <div className={styles.thumbnails}>
          {photos.map((image, position) => (
            <button
              key={`${position}-${image}`}
              type="button"
              className={`${styles.thumbnail} ${position === index ? styles.thumbnailActive : ''}`}
              aria-label={`Ver foto ${position + 1}`}
              onClick={() => setCurrentIndex(position)}
            >
              <img className={styles.thumbnailImage} src={image} alt="" loading="lazy" />
            </button>
          ))}
        </div>
      )}
    </div>
  )
}
