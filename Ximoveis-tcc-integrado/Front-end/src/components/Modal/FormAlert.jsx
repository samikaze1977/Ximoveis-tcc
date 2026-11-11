import styles from './AuthModalCard.module.css'

export default function FormAlert({ message }) {
  if (!message) return null

  return (
    <p className={styles.alert} role="alert">
      {message}
    </p>
  )
}
