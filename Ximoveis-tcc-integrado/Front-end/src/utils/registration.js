/**
 * Validação do formulário de cadastro, separada do modal para ser testada sem
 * navegador. As regras repetem as de UserStoreRequest (e de GoogleLoginRequest,
 * no cadastro pelo Google); a API confere tudo de novo.
 */

import { onlyDigits } from './masks.js'
import { isPasswordTooLong, isValidCPF, isValidEmail, isValidPassword } from './validators.js'

const MIN_PHONE_DIGITS = 10

/**
 * Erros do cadastro, como `{ campo: mensagem }`. Com `withGoogle`, e-mail e
 * senha ficam de fora: o e-mail vem confirmado pelo Google e não há senha.
 */
export function validateRegistration(form, { withGoogle = false } = {}) {
  const errors = {}

  if (!form.name.trim() || form.name.trim().length < 3) {
    errors.name = 'Informe seu nome completo.'
  }
  if (!isValidCPF(form.cpf)) {
    errors.cpf = 'Informe um CPF válido.'
  }
  if (onlyDigits(form.phoneNumber).length < MIN_PHONE_DIGITS) {
    errors.phoneNumber = 'Informe um telefone com DDD.'
  }

  if (withGoogle) return errors

  if (!form.email.trim()) {
    errors.email = 'Informe seu e-mail.'
  } else if (!isValidEmail(form.email)) {
    errors.email = 'Informe um e-mail válido.'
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
