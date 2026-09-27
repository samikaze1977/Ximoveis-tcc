import { Link } from 'react-router-dom'
import {
  TruckIcon,
  WrenchIcon,
  SparkleIcon,
  SofaIcon,
  PaintRollerIcon,
  LeafIcon,
  ArrowRightIcon,
} from '../icons/Icons'
import { SERVICE_CATEGORIES } from '../../data/serviceCategories'
import styles from './ServicesSection.module.css'

const ICONS_BY_KEY = {
  truck: TruckIcon,
  wrench: WrenchIcon,
  sparkle: SparkleIcon,
  sofa: SofaIcon,
  paintRoller: PaintRollerIcon,
  leaf: LeafIcon,
}

/** Cada categoria leva à vitrine de serviços já filtrada por ela. */
function categoryLink(label) {
  return `/servicos?${new URLSearchParams({ category: label })}`
}

export default function ServicesSection() {
  return (
    <section className={styles.section}>
      <div className="container">
        <div className={styles.header}>
          <h2 className={styles.title}>Precisa de ajuda com a mudança?</h2>
          <p className={styles.subtitle}>Encontre prestadores de serviço de confiança</p>
        </div>

        <div className={styles.grid}>
          {SERVICE_CATEGORIES.map((service) => {
            const Icon = ICONS_BY_KEY[service.icon]
            return (
              <Link key={service.id} to={categoryLink(service.label)} className={styles.card}>
                <span className={styles.iconBadge}>
                  <Icon className={styles.icon} />
                </span>
                {service.label}
              </Link>
            )
          })}
        </div>

        <div className={styles.footer}>
          <Link className={styles.viewAllButton} to="/servicos">
            Ver todos os serviços
            <ArrowRightIcon className={styles.arrowIcon} />
          </Link>
        </div>
      </div>
    </section>
  )
}
