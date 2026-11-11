import { useState } from 'react'
import ModalOverlay from './ModalOverlay'
import AuthModalCard from './AuthModalCard'
import FormField from './FormField'
import FormAlert from './FormAlert'
import { MailIcon } from '../icons/Icons'
import {
  isValidEmail,
  isValidCPF,
  isValidPassword,
  isPasswordTooLong,
} from '../../utils/validators'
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

const MIN_PHONE_DIGITS = 10

function validate(form) {
  const errors = {}

  if (!form.name.trim() || form.name.trim().length < 3) {
    errors.name = 'Informe seu nome completo.'
  }
  if (!isValidCPF(form.cpf)) {
    errors.cpf = 'Informe um CPF válido.'
  }
  if (!form.email.trim()) {
    errors.email = 'Informe seu e-mail.'
  } else if (!isValidEmail(form.email)) {
    errors.email = 'Informe um e-mail válido.'
  }
  if (onlyDigits(form.phoneNumber).length < MIN_PHONE_DIGITS) {
    errors.phoneNumber = 'Informe um telefone com DDD.'
  }
  if (!form.password.trim()) {
    errors.password = 'Informe uma senha.'
  } else if (!isValidPassword(form.password)) {
    errors.password = 'A senha deve ter no mínimo 8 caracteres.'
  } else if (isPasswordTooLong(form.password)) {
    errors.password = 'A senha é longa demais. Use no máximo 72 caracteres — acentos contam como dois.'
  }
  if (form.confirmPassword !== form.password) {
    errors.confirmPassword = 'As senhas não coincidem.'
  }

  return errors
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

export default function RegisterModal({ onClose, onSwitchToLogin }) {
  const { signUp } = useAuth()
  const [form, setForm] = useState(initialForm)
  const [errors, setErrors] = useState({})
  const [alert, setAlert] = useState('')
  const [isSubmitting, setIsSubmitting] = useState(false)

  function updateField(field, value) {
    setForm((prev) => ({ ...prev, [field]: value }))
  }

  async function handleSubmit(event) {
    event.preventDefault()

    if (isSubmitting) return

    setAlert('')

    const validationErrors = validate(form)
    setErrors(validationErrors)
    if (Object.keys(validationErrors).length > 0) return

    setIsSubmitting(true)

    try {
      await signUp({
        name: form.name.trim(),
        cpf: onlyDigits(form.cpf),
        email: form.email,
        phoneNumber: onlyDigits(form.phoneNumber),
        password: form.password,
        passwordConfirmation: form.confirmPassword,
      })
      onClose()
    } catch (error) {
      if (!(error instanceof ApiError)) throw error

      setErrors(translateFieldErrors(error.fieldErrors))
      setAlert(error.message)
    } finally {
      setIsSubmitting(false)
    }
  }

  return (
    <ModalOverlay onClose={onClose} labelledBy="register-modal-title">
      <AuthModalCard
        titleId="register-modal-title"
        title="Criar nova conta"
        subtitle="Cadastre-se para começar a anunciar"
        onClose={onClose}
      >
        <form className={styles.form} onSubmit={handleSubmit} noValidate>
          <FormAlert message={alert} />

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
            label="E-mail"
            icon={MailIcon}
            type="email"
            placeholder="seu@email.com"
            value={form.email}
            onChange={(event) => updateField('email', event.target.value)}
            error={errors.email}
            autoComplete="email"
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

          <button type="submit" className={styles.submitButton} disabled={isSubmitting}>
            {isSubmitting ? 'Cadastrando...' : 'Cadastrar'}
          </button>
        </form>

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
