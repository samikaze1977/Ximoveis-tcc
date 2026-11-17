import { useState } from 'react'
import ModalOverlay from './ModalOverlay'
import AuthModalCard from './AuthModalCard'
import FormField from './FormField'
import FormAlert from './FormAlert'
import GoogleSignInButton from './GoogleSignInButton'
import { MailIcon } from '../icons/Icons'
import { isValidEmail, looksLikeCPF } from '../../utils/validators'
import { useAuth } from '../../context/AuthContext'
import { ApiError } from '../../services/api'
import styles from './AuthModalCard.module.css'

function validate({ identifier, password }) {
  const errors = {}
  const trimmed = identifier.trim()

  if (!trimmed) {
    errors.identifier = 'Informe seu e-mail ou CPF.'
  } else if (looksLikeCPF(trimmed)) {
    // 11 dígitos bastam (looksLikeCPF): o cálculo dos dígitos verificadores fica
    // no cadastro, para não trancar para fora contas antigas, aceitas assim.
  } else if (!isValidEmail(trimmed)) {
    errors.identifier = 'Informe um e-mail ou CPF válido.'
  }

  if (!password) errors.password = 'Informe sua senha.'

  return errors
}

/**
 * A API valida `email` ou `cpf`; a tela tem um campo só. Os dois nomes precisam
 * cair no mesmo lugar para que o erro do servidor apareça sob o campo certo.
 */
const API_FIELD_TO_FORM_FIELD = {
  email: 'identifier',
  cpf: 'identifier',
}

function translateFieldErrors(fieldErrors) {
  return Object.fromEntries(
    Object.entries(fieldErrors).map(([field, message]) => [
      API_FIELD_TO_FORM_FIELD[field] ?? field,
      message,
    ]),
  )
}

export default function LoginModal({ onClose, onSwitchToRegister, onGoogleRegistration, notice = '' }) {
  const { signIn, signInWithGoogle } = useAuth()
  const [identifier, setIdentifier] = useState('')
  const [password, setPassword] = useState('')
  const [errors, setErrors] = useState({})
  // `notice` é o aviso de quem chegou aqui por sessão expirada; uma tentativa
  // de login depois dele passa a mostrar o resultado dela no mesmo lugar.
  const [alert, setAlert] = useState(notice)
  const [isSubmitting, setIsSubmitting] = useState(false)

  async function handleSubmit(event) {
    event.preventDefault()

    if (isSubmitting) return

    setAlert('')

    const validationErrors = validate({ identifier, password })
    setErrors(validationErrors)
    if (Object.keys(validationErrors).length > 0) return

    setIsSubmitting(true)

    try {
      await signIn({ identifier, password })
      onClose()
    } catch (error) {
      if (!(error instanceof ApiError)) throw error

      setErrors(translateFieldErrors(error.fieldErrors))
      setAlert(error.message)
    } finally {
      setIsSubmitting(false)
    }
  }

  /**
   * O Google confirmou a conta. Se ela já existe aqui, a sessão abre; se é a
   * primeira vez deste e-mail, o cadastro continua no outro modal, pedindo só
   * o que o Google não informa (CPF e telefone).
   */
  async function handleGoogleCredential(credential) {
    if (isSubmitting) return

    setAlert('')
    setErrors({})
    setIsSubmitting(true)

    try {
      const result = await signInWithGoogle({ credential })

      if (result.registrationRequired) {
        onGoogleRegistration?.({ credential, name: result.name, email: result.email })
      } else {
        onClose()
      }
    } catch (error) {
      if (!(error instanceof ApiError)) throw error

      setAlert(error.message)
    } finally {
      setIsSubmitting(false)
    }
  }

  return (
    <ModalOverlay onClose={onClose} labelledBy="login-modal-title">
      <AuthModalCard
        titleId="login-modal-title"
        title="Bem-vindo de volta"
        subtitle="Entre com sua conta para continuar"
        onClose={onClose}
      >
        <form className={styles.form} onSubmit={handleSubmit} noValidate>
          <FormAlert message={alert} />

          <FormField
            id="login-identifier"
            label="E-mail ou CPF"
            icon={MailIcon}
            type="text"
            placeholder="seu@email.com ou 000.000.000-00"
            value={identifier}
            onChange={(event) => setIdentifier(event.target.value)}
            error={errors.identifier}
            autoComplete="username"
          />

          <FormField
            id="login-password"
            label="Senha"
            type="password"
            placeholder="••••••••"
            value={password}
            onChange={(event) => setPassword(event.target.value)}
            error={errors.password}
            autoComplete="current-password"
          />

          <button type="submit" className={styles.submitButton} disabled={isSubmitting}>
            {isSubmitting ? 'Entrando...' : 'Entrar'}
          </button>
        </form>

        <GoogleSignInButton onCredential={handleGoogleCredential} label="signin_with" disabled={isSubmitting} />

        <hr className={styles.divider} />

        <p className={styles.footerText}>
          Não tem uma conta?{' '}
          <button type="button" className={styles.footerLink} onClick={onSwitchToRegister}>
            Cadastre-se
          </button>
        </p>
      </AuthModalCard>
    </ModalOverlay>
  )
}
