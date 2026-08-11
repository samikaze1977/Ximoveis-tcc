import { MapPinIcon, ClockIcon } from '../icons/Icons'
import styles from './PropertyDetails.module.css'

export default function StreetViewPlaceholder({ address }) {
  return (
    <div className={styles.sectionCard}>
      <h2 className={styles.sectionTitle}>
        <MapPinIcon className={styles.specIcon} />
        Street View
      </h2>

      <div className={styles.streetViewBox}>
        <span className={styles.streetViewBadge}>
          <MapPinIcon className={styles.streetViewBadgeIcon} />
          Google Maps
        </span>

        <div className={styles.streetViewOverlay}>
          <div className={styles.streetViewCard}>
            <span className={styles.streetViewIconWrap}>
              <MapPinIcon className={styles.streetViewIcon} />
            </span>
            <p className={styles.streetViewAddress}>
              {address.street}, {address.number}
            </p>
            <p className={styles.streetViewNeighborhood}>
              {address.neighborhood}, {address.city}
            </p>
            <span className={styles.streetViewSoon}>
              <ClockIcon className={styles.streetViewSoonIcon} />
              Google Street View em breve
            </span>
          </div>
        </div>
      </div>

      <p className={styles.streetViewCaption}>
        <ClockIcon className={styles.streetViewCaptionIcon} />
        A navegação em Street View estará disponível após a integração com a API do Google Maps.
      </p>
    </div>
  )
}
