import { useState } from 'react'
import ModalOverlay from './ModalOverlay'
import AuthModalCard from './AuthModalCard'
import FormField from './FormField'
import FormAlert from './FormAlert'
import GoogleSignInButton from './GoogleSignInButton'
import { MailIcon } from '../icons/Icons'
import { validateRegistration } from '../../utils/registration'
import { maskCPF, maskPhone, onlyDigits } from '../../utils/masks'
import { useAuth } from '../../context/AuthContext'
import { ApiError } from '../../services/api'
import styles from './AuthModalCard.module.css'

const initialForm = {
  name: '',
  cpf: '',
  email: '',
  phoneNumber: '',
  password: '',
  confirmPassword: '',
}

/**
 * O backend nomeia os campos em snake_case; o `errors` do formulário usa os
 * nomes dos campos da tela.
 */
const API_FIELD_TO_FORM_FIELD = {
  phone_number: 'phoneNumber',
  password_confirmation: 'confirmPassword',
}

function translateFieldErrors(fieldErrors) {
  return Object.fromEntries(
    Object.entries(fieldErrors).map(([field, message]) => [
      API_FIELD_TO_FORM_FIELD[field] ?? field,
      message,
    ]),
  )
}

/**
 * Cadastro. Tem dois caminhos, na mesma tela:
 *
 * - o comum, com todos os campos e uma senha;
 * - pelo Google (`google` vem do modal de login, ou do botão daqui): nome e
 *   e-mail chegam da conta Google e não há senha. Sobram o CPF, exigido para
 *   anunciar, e o telefone, que é o contato mostrado nos anúncios.
 */
export default function RegisterModal({ onClose, onSwitchToLogin, onRegistered, google = null }) {
  const { signUp, signInWithGoogle } = useAuth()
  // { credential, name, email } enquanto o cadastro segue pelo Google
  const [googleAccount, setGoogleAccount] = useState(google)
  const [form, setForm] = useState(() =>
    google ? { ...initialForm, name: google.name ?? '', email: google.email ?? '' } : initialForm,
  )
  const [errors, setErrors] = useState({})
  const [alert, setAlert] = useState('')
  const [isSubmitting, setIsSubmitting] = useState(false)

  const withGoogle = googleAccount !== null

  function updateField(field, value) {
    setForm((prev) => ({ ...prev, [field]: value }))
  }

  /** Volta ao cadastro comum, mantendo o que já foi digitado. */
  function leaveGoogle() {
    setGoogleAccount(null)
    setErrors({})
    setAlert('')
  }

  /**
   * O botão do Google deste modal. Conta que já existe: entra direto. Conta
   * nova: o formulário encolhe para o que falta, com nome e e-mail preenchidos.
   */
  async function handleGoogleCredential(credential) {
    if (isSubmitting) return

    setAlert('')
    setErrors({})
    setIsSubmitting(true)

    try {
      const result = await signInWithGoogle({ credential })

      if (!result.registrationRequired) {
        onClose()
        return
      }

      setGoogleAccount({ credential, name: result.name, email: result.email })
      setForm((prev) => ({ ...prev, name: prev.name.trim() || result.name, email: result.email }))
    } catch (error) {
      if (!(error instanceof ApiError)) throw error

      setAlert(error.message)
    } finally {
      setIsSubmitting(false)
    }
  }

  async function handleSubmit(event) {
    event.preventDefault()

    if (isSubmitting) return

    setAlert('')

    const validationErrors = validateRegistration(form, { withGoogle })
    setErrors(validationErrors)
    if (Object.keys(validationErrors).length > 0) return

    setIsSubmitting(true)

    try {
      if (withGoogle) {
        await signInWithGoogle({
          credential: googleAccount.credential,
          name: form.name.trim(),
          cpf: onlyDigits(form.cpf),
          phoneNumber: onlyDigits(form.phoneNumber),
        })
      } else {
        await signUp({
          name: form.name.trim(),
          cpf: onlyDigits(form.cpf),
          email: form.email,
          phoneNumber: onlyDigits(form.phoneNumber),
          password: form.password,
          passwordConfirmation: form.confirmPassword,
        })

        // cadastro comum: o código de verificação já foi para o e-mail, e o
        // site pede para digitá-lo. Pelo Google o e-mail nasce verificado.
        if (onRegistered) {
          onRegistered()
          return
        }
      }

      onClose()

    } catch (error) {
      if (!(error instanceof ApiError)) throw error

      setErrors(translateFieldErrors(error.fieldErrors))
      setAlert(error.message)

      // A confirmação do Google vale por uma hora: vencida, é preciso clicar
      // no botão de novo, e o formulário volta a mostrá-lo.
      if (withGoogle && error.code === 'google_token_invalid') {
        setGoogleAccount(null)
        setAlert('A confirmação do Google expirou. Clique em "Continuar com o Google" de novo.')
      }
    } finally {
      setIsSubmitting(false)
    }
  }

  return (
    <ModalOverlay onClose={onClose} labelledBy="register-modal-title">
      <AuthModalCard
        titleId="register-modal-title"
        title={withGoogle ? 'Quase lá' : 'Criar nova conta'}
        subtitle={withGoogle ? 'Só mais dois dados para criar sua conta' : 'Cadastre-se para começar a anunciar'}
        onClose={onClose}
      >
        <form className={styles.form} onSubmit={handleSubmit} noValidate>
          <FormAlert message={alert} />

          {withGoogle && (
            <p className={styles.notice}>
              Sua conta do Google foi confirmada. Informe o CPF e o telefone: o CPF é exigido para
              anunciar e o telefone é o contato que aparece nos seus anúncios. Você não precisa criar
              senha.
            </p>
          )}

          <FormField
            id="register-name"
            label="Nome completo"
            type="text"
            placeholder="Seu nome"
            value={form.name}
            onChange={(event) => updateField('name', event.target.value)}
            error={errors.name}
            autoComplete="name"
          />

          <FormField
            id="register-cpf"
            label="CPF"
            type="text"
            inputMode="numeric"
            placeholder="000.000.000-00"
            value={form.cpf}
            onChange={(event) => updateField('cpf', maskCPF(event.target.value))}
            error={errors.cpf}
            maxLength={14}
          />

          <FormField
            id="register-email"
            label={withGoogle ? 'E-mail (da sua conta do Google)' : 'E-mail'}
            icon={MailIcon}
            type="email"
            placeholder="seu@email.com"
            value={form.email}
            onChange={(event) => updateField('email', event.target.value)}
            error={errors.email}
            autoComplete="email"
            readOnly={withGoogle}
          />

          <FormField
            id="register-phone"
            label="Telefone"
            type="tel"
            inputMode="numeric"
            placeholder="(11) 90000-0000"
            value={form.phoneNumber}
            onChange={(event) => updateField('phoneNumber', maskPhone(event.target.value))}
            error={errors.phoneNumber}
            autoComplete="tel"
            maxLength={15}
          />

          {!withGoogle && (
            <>
              <FormField
                id="register-password"
                label="Senha"
                type="password"
                placeholder="Mínimo 8 caracteres"
                value={form.password}
                onChange={(event) => updateField('password', event.target.value)}
                error={errors.password}
                autoComplete="new-password"
              />

              <FormField
                id="register-confirm-password"
                label="Confirmar senha"
                type="password"
                placeholder="Digite a senha novamente"
                value={form.confirmPassword}
                onChange={(event) => updateField('confirmPassword', event.target.value)}
                error={errors.confirmPassword}
                autoComplete="new-password"
              />
            </>
          )}

          <button type="submit" className={styles.submitButton} disabled={isSubmitting}>
            {isSubmitting ? 'Cadastrando...' : withGoogle ? 'Criar conta' : 'Cadastrar'}
          </button>

          {withGoogle && (
            <button type="button" className={styles.textButton} onClick={leaveGoogle}>
              Cadastrar com e-mail e senha
            </button>
          )}
        </form>

        {!withGoogle && (
          <GoogleSignInButton onCredential={handleGoogleCredential} label="signup_with" disabled={isSubmitting} />
        )}

        <hr className={styles.divider} />

        <p className={styles.footerText}>
          Já tem uma conta?{' '}
          <button type="button" className={styles.footerLink} onClick={onSwitchToLogin}>
            Entrar
          </button>
        </p>
      </AuthModalCard>
    </ModalOverlay>
  )
}
