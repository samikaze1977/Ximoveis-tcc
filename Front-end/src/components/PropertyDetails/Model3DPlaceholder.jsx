import { CubeIcon } from '../icons/Icons'
import styles from './PropertyDetails.module.css'

export default function Model3DPlaceholder() {
  return (
    <div className={styles.sectionCard}>
      <h2 className={styles.sectionTitle}>Modelo 3D</h2>
      <div className={styles.placeholderBox}>
        <span className={styles.placeholderIconWrap}>
          <CubeIcon className={styles.placeholderIcon} />
        </span>
        <p className={styles.placeholderTitle}>Modelo 3D Indisponível</p>
        <p className={styles.placeholderText}>Não há modelos 3D disponíveis para este imóvel</p>
      </div>
    </div>
  )
}
