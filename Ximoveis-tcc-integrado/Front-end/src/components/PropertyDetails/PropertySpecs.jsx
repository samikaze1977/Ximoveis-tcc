import { BedIcon, BathIcon, AreaIcon } from '../icons/Icons'
import styles from './PropertyDetails.module.css'

export default function PropertySpecs({ bedrooms, bathrooms, area }) {
  return (
    <div className={styles.sectionCard}>
      <h2 className={styles.sectionTitle}>Características</h2>
      <div className={styles.specsGrid}>
        <div className={styles.specItem}>
          <span className={styles.specIconWrap}>
            <BedIcon className={styles.specIcon} />
          </span>
          <div>
            <p className={styles.specLabel}>Quartos</p>
            <p className={styles.specValue}>{bedrooms}</p>
          </div>
        </div>
        <div className={styles.specItem}>
          <span className={styles.specIconWrap}>
            <BathIcon className={styles.specIcon} />
          </span>
          <div>
            <p className={styles.specLabel}>Banheiros</p>
            <p className={styles.specValue}>{bathrooms}</p>
          </div>
        </div>
        <div className={styles.specItem}>
          <span className={styles.specIconWrap}>
            <AreaIcon className={styles.specIcon} />
          </span>
          <div>
            <p className={styles.specLabel}>Área</p>
            <p className={styles.specValue}>{area} m²</p>
          </div>
        </div>
      </div>
    </div>
  )
}
