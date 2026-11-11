import { CloseIcon, HomeIcon } from '../icons/Icons'
import { AUTH_MODAL_IMAGE_URL } from '../../data/mock'
import styles from './AuthModalCard.module.css'

export default function AuthModalCard({ titleId, title, subtitle, onClose, children }) {
  return (
    <div className={styles.card}>
      <button
        type="button"
        className={styles.closeButton}
        onClick={onClose}
        aria-label="Fechar"
      >
        <CloseIcon className={styles.closeIcon} />
      </button>

      <div className={styles.imageWrap}>
        <img className={styles.image} src={AUTH_MODAL_IMAGE_URL} alt="" />
        <div className={styles.imageOverlay} />
      </div>

      <span className={styles.badge}>
        <HomeIcon className={styles.badgeIcon} />
      </span>

      <div className={styles.content}>
        <h2 id={titleId} className={styles.title}>
          {title}
        </h2>
        <p className={styles.subtitle}>{subtitle}</p>
        {children}
      </div>
    </div>
  )
}
