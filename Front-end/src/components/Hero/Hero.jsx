import { BuildingIcon } from '../icons/Icons'
import { HERO_IMAGE_URL, PROPERTY_COUNT_LABEL } from '../../data/mock'
import SearchCard from '../SearchCard/SearchCard'
import styles from './Hero.module.css'

export default function Hero({ onAuthRequired }) {
  return (
    <section
      className={styles.hero}
      style={{ '--hero-image': `url(${HERO_IMAGE_URL})` }}
    >
      <div className={`container ${styles.content}`}>
        <span className={styles.badge}>
          <BuildingIcon className={styles.badgeIcon} />
          {PROPERTY_COUNT_LABEL}
        </span>

        <h1 className={styles.title}>
          Encontre o imóvel
          <br />
          <span className={styles.titleHighlight}>ideal para você</span>
        </h1>

        <p className={styles.subtitle}>
          Milhares de anúncios de venda e aluguel em todo o Brasil. Rápido, seguro e sem
          burocracia.
        </p>

        <SearchCard onAuthRequired={onAuthRequired} />
      </div>
    </section>
  )
}
