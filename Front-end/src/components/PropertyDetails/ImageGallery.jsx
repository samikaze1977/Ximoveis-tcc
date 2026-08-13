import { useState } from 'react'
import { ArrowLeftIcon, ArrowRightIcon } from '../icons/Icons'
import styles from './ImageGallery.module.css'

export default function ImageGallery({ images, alt }) {
  const [currentIndex, setCurrentIndex] = useState(0)

  function showPrevious() {
    setCurrentIndex((prev) => (prev === 0 ? images.length - 1 : prev - 1))
  }

  function showNext() {
    setCurrentIndex((prev) => (prev === images.length - 1 ? 0 : prev + 1))
  }

  return (
    <div className={styles.gallery}>
      <div className={styles.mainImageWrap}>
        <img className={styles.mainImage} src={images[currentIndex]} alt={alt} />

        {images.length > 1 && (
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

      {images.length > 1 && (
        <div className={styles.thumbnails}>
          {images.map((image, index) => (
            <button
              key={image + index}
              type="button"
              className={`${styles.thumbnail} ${index === currentIndex ? styles.thumbnailActive : ''}`}
              aria-label={`Ver foto ${index + 1}`}
              onClick={() => setCurrentIndex(index)}
            >
              <img className={styles.thumbnailImage} src={image} alt="" />
            </button>
          ))}
        </div>
      )}
    </div>
  )
}
