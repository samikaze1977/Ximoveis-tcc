import ModalOverlay from '../Modal/ModalOverlay'
import AuthModalCard from '../Modal/AuthModalCard'
import EmailCodeForm from './EmailCodeForm'
import { useAuth } from '../../context/AuthContext'
import styles from './EmailVerification.module.css'

/**
 * Abre logo depois do cadastro: o código de 6 dígitos foi para o e-mail da
 * conta e é só digitá-lo aqui. Dá para fechar e verificar depois, pelo Perfil;
 * nada no site depende disso.
 */
export default function VerifyEmailModal({ onClose }) {
  const { user } = useAuth()

  return (
    <ModalOverlay onClose={onClose} labelledBy="verify-email-title">
      <AuthModalCard
        titleId="verify-email-title"
        title="Confirme seu e-mail"
        subtitle={`Enviamos um código de 6 dígitos para ${user?.email ?? 'o seu e-mail'}`}
        onClose={onClose}
      >
        <EmailCodeForm onVerified={onClose} />

        <p className={styles.modalNote}>
          Não chegou? Veja a caixa de spam ou peça um novo código. Você também pode verificar depois,
          pelo Perfil.
        </p>

        <button type="button" className={styles.later} onClick={onClose}>
          Verificar depois
        </button>
      </AuthModalCard>
    </ModalOverlay>
  )
}
