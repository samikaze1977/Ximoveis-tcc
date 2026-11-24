import { useAuth } from '../../context/AuthContext'
import { isEmailVerified } from '../../utils/emailVerification'
import EmailCodeForm from './EmailCodeForm'
import styles from './EmailVerification.module.css'

/**
 * Situação do e-mail da conta, no Perfil: verificado, ou o campo para digitar
 * o código que chegou no e-mail (com "Reenviar código"). A verificação não
 * bloqueia nada no site; é só a prova de que o e-mail é da pessoa.
 */
export default function EmailVerificationStatus() {
  const { user } = useAuth()

  if (!user) return null

  if (isEmailVerified(user)) {
    return (
      <p className={`${styles.status} ${styles.statusOk}`}>
        <span aria-hidden="true">✓</span> E-mail verificado
      </p>
    )
  }

  return (
    <div className={`${styles.status} ${styles.statusPending}`}>
      <p className={styles.statusText}>
        E-mail <strong>ainda não verificado</strong>. Digite o código de 6 dígitos que enviamos para{' '}
        {user.email}.
      </p>

      <EmailCodeForm />
    </div>
  )
}
