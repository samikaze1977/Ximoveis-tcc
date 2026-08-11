import { useAuth } from '../../context/AuthContext'
import { WrenchIcon } from '../icons/Icons'
import styles from './AdminPlaceholder.module.css'

export default function AdminPlaceholder() {
  const { signOut } = useAuth()

  return (
    <main className={styles.wrapper}>
      <div className={`container ${styles.content}`}>
        <span className={styles.icon}>
          <WrenchIcon />
        </span>
        <h1 className={styles.title}>Área do administrador em construção</h1>
        <p className={styles.subtitle}>
          Estamos preparando o painel administrativo. Em breve você poderá gerenciar o
          ImóvelHub por aqui.
        </p>
        <button type="button" className={styles.button} onClick={signOut}>
          Sair
        </button>
      </div>
    </main>
  )
}
