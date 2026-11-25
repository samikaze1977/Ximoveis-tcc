import { Link } from 'react-router-dom'
import { DEMO_RIGHTS_NOTICE } from '../../pages/TermsPage'
import styles from './Footer.module.css'

/**
 * As coordenadas dos imóveis vêm do OpenStreetMap (Nominatim), e a licença
 * dos dados (ODbL) exige o crédito visível no site.
 *
 * Os anúncios de demonstração usam imagens e dados de terceiros: o aviso de
 * direitos reservados e de uso acadêmico fica em todas as páginas, e os Termos
 * explicam o detalhe.
 */
export default function Footer() {
  return (
    <footer className={styles.footer}>
      <div className={`container ${styles.content}`}>
        <p className={styles.notice}>{DEMO_RIGHTS_NOTICE}</p>
        <p className={styles.line}>
          <Link to="/termos" className={styles.link}>
            Termos de uso
          </Link>
          {' · '}
          <Link to="/equipe" className={styles.link}>
            Equipe
          </Link>
          {' · '}
          Dados de localização ©{' '}
          <a
            href="https://www.openstreetmap.org/copyright"
            target="_blank"
            rel="noopener noreferrer"
            className={styles.link}
          >
            OpenStreetMap contributors
          </a>
        </p>
      </div>
    </footer>
  )
}
