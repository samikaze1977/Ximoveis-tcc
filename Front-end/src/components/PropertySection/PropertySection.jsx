import { FilterIcon, ArrowRightIcon } from '../icons/Icons'
import PropertyCard from '../PropertyCard/PropertyCard'
import styles from './PropertySection.module.css'

export default function PropertySection({
  title,
  subtitle,
  properties,
  columns = 3,
  showCount = false,
  showViewAllButton = false,
  onViewDetails,
}) {
  return (
    <section className={styles.section} style={{ '--cols': columns }}>
      <div className="container">
        <div className={styles.header}>
          <div className={styles.titleGroup}>
            <h2 className={styles.title}>{title}</h2>
            <p className={styles.subtitle}>{subtitle}</p>
          </div>

          {showCount && (
            <span className={styles.count}>
              <FilterIcon className={styles.countIcon} />
              {properties.length} imóveis
            </span>
          )}
        </div>

        <div className={styles.grid}>
          {properties.map((property) => (
            <PropertyCard key={property.id} property={property} onViewDetails={onViewDetails} />
          ))}
        </div>

        {showViewAllButton && (
          <div className={styles.footer}>
            <a className={styles.viewAllButton} href="#">
              Ver todos os imóveis
              <ArrowRightIcon className={styles.arrowIcon} />
            </a>
          </div>
        )}
      </div>
    </section>
  )
}
