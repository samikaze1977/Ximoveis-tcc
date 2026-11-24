import { useNavigate } from 'react-router-dom'
import PropertyCard from '../PropertyCard/PropertyCard'
import styles from './Recommendations.module.css'

/**
 * "Imóveis parecidos perto daqui": faixa de cards abaixo do detalhe. Os dados
 * vêm da página (uma só chamada serve a esta faixa e à coluna de serviços).
 * Sem nada para sugerir, a seção some.
 */
export function RecommendedProperties({ items, onAuthRequired }) {
  const navigate = useNavigate()

  if (!items?.length) return null

  return (
    <div className={`container ${styles.wrapper}`}>
      <section className={styles.section} aria-label="Imóveis parecidos perto daqui">
        <h2 className={styles.title}>Imóveis parecidos perto daqui</h2>
        <div className={styles.grid}>
          {items.map((item) => (
            <div className={styles.cardSlot} key={item.id}>
              <PropertyCard
                property={item}
                onViewDetails={(id) => navigate(`/anuncio/${id}`)}
                onAuthRequired={onAuthRequired}
              />
            </div>
          ))}
        </div>
      </section>
    </div>
  )
}

/**
 * "Serviços na região": lista compacta para a coluna da direita, ao lado do
 * contato — o visitante vê quem atende o imóvel sem rolar até o fim da página.
 */
export function RecommendedServices({ items }) {
  const navigate = useNavigate()

  if (!items?.length) return null

  return (
    <section className={styles.services} aria-label="Serviços na região">
      <h2 className={styles.servicesTitle}>Serviços na região</h2>
      <ul className={styles.serviceList}>
        {items.map((item) => (
          <li key={item.id}>
            <button
              type="button"
              className={styles.serviceItem}
              onClick={() => navigate(`/anuncio/${item.id}`)}
            >
              <span className={styles.serviceCategory}>{item.category}</span>
              <span className={styles.serviceName}>{item.title}</span>
              <span className={styles.serviceMeta}>
                <span className={styles.servicePrice}>{item.price}</span>
                <span>{item.location}</span>
              </span>
            </button>
          </li>
        ))}
      </ul>
    </section>
  )
}
