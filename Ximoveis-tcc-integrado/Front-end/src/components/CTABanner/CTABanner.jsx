import { Link } from 'react-router-dom'
import styles from './CTABanner.module.css'

// O botão era um <button> sem ação: clicar não fazia nada. Agora leva ao
// cadastro do anúncio, que pede login a quem ainda não entrou.
export default function CTABanner() {
  return (
    <section className={styles.banner}>
      <div className={`container ${styles.content}`}>
        <h2 className={styles.title}>Tem um imóvel ou serviço para anunciar?</h2>
        <p className={styles.subtitle}>
          Anuncie grátis, com fotos, mapa e descrição feita com ajuda da IA.
        </p>
        <Link to="/anunciar" className={styles.button}>
          Anunciar Gratuitamente
        </Link>
      </div>
    </section>
  )
}
