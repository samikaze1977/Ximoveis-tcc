import { Link } from 'react-router-dom'
import { FilterIcon, ArrowRightIcon } from '../icons/Icons'
import PropertyCard from '../PropertyCard/PropertyCard'
import styles from './PropertySection.module.css'

/**
 * Vitrine resumida da tela inicial. `totalCount` é o total da busca inteira —
 * a seção mostra só os primeiros, e contar pelos cards diria "6 imóveis" para
 * uma vitrine com trinta.
 */
export default function PropertySection({
  title,
  subtitle,
  properties,
  status = 'ready', // 'loading' | 'ready' | 'error'
  totalCount,
  columns = 3,
  showCount = false,
  viewAllTo,
  viewAllLabel = 'Ver todos os imóveis',
  onViewDetails,
  onAuthRequired,
}) {
  const count = totalCount ?? properties.length

  return (
    <section className={styles.section} style={{ '--cols': columns }}>
      <div className="container">
        <div className={styles.header}>
          <div className={styles.titleGroup}>
            <h2 className={styles.title}>{title}</h2>
            <p className={styles.subtitle}>{subtitle}</p>
          </div>

          {showCount && status === 'ready' && (
            <span className={styles.count}>
              <FilterIcon className={styles.countIcon} />
              {count} {count === 1 ? 'imóvel' : 'imóveis'}
            </span>
          )}
        </div>

        {status === 'loading' && <p className={styles.state}>Carregando anúncios...</p>}

        {status === 'error' && (
          <p className={`${styles.state} ${styles.stateError}`} role="alert">
            Não foi possível carregar os anúncios.
          </p>
        )}

        {status === 'ready' && properties.length === 0 && (
          <p className={styles.state}>Ainda não há anúncios por aqui.</p>
        )}

        {status === 'ready' && properties.length > 0 && (
          <div className={styles.grid}>
            {properties.map((property) => (
              <PropertyCard
                key={property.id}
                property={property}
                onViewDetails={onViewDetails}
                onAuthRequired={onAuthRequired}
              />
            ))}
          </div>
        )}

        {viewAllTo && (
          <div className={styles.footer}>
            <Link className={styles.viewAllButton} to={viewAllTo}>
              {viewAllLabel}
              <ArrowRightIcon className={styles.arrowIcon} />
            </Link>
          </div>
        )}
      </div>
    </section>
  )
}
