import styles from './CTABanner.module.css'

export default function CTABanner() {
  return (
    <section className={styles.banner}>
      <div className={`container ${styles.content}`}>
        <h2 className={styles.title}>Tem um imóvel para anunciar?</h2>
        <p className={styles.subtitle}>
          Anuncie grátis e alcance milhares de compradores e locatários em todo o Brasil.
        </p>
        <button type="button" className={styles.button}>
          Anunciar Gratuitamente
        </button>
      </div>
    </section>
  )
}
