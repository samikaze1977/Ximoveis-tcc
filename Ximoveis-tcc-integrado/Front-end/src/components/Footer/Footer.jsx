import styles from './Footer.module.css'

/**
 * As coordenadas dos imóveis vêm do OpenStreetMap (Nominatim), e a licença
 * dos dados (ODbL) exige o crédito visível no site.
 */
export default function Footer() {
  return (
    <footer className={styles.footer}>
      <div className={`container ${styles.content}`}>
        Dados de localização ©{' '}
        <a
          href="https://www.openstreetmap.org/copyright"
          target="_blank"
          rel="noopener noreferrer"
          className={styles.link}
        >
          OpenStreetMap contributors
        </a>
      </div>
    </footer>
  )
}
