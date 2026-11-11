import { HERO_IMAGE_URL } from '../../data/mock'
import styles from './PageBackdrop.module.css'

/**
 * Camada de fundo das páginas internas. Fica atrás do conteúdo e é puramente
 * decorativa, por isso sai da árvore de acessibilidade.
 */
export default function PageBackdrop({ image = HERO_IMAGE_URL }) {
  return (
    <div className={styles.backdrop} aria-hidden="true">
      <div className={styles.image} style={{ '--backdrop-image': `url(${image})` }} />
      <div className={styles.veil} />
    </div>
  )
}
