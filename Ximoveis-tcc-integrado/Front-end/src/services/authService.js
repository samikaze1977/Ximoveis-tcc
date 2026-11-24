import { apiRequest } from './api'
import { looksLikeCPF, normalizeEmail } from '../utils/validators'
import { onlyDigits } from '../utils/masks'

/**
 * A tela oferece um único campo de identificação; a API espera `email` **ou**
 * `cpf`. Traduzir aqui mantém o formulário sem regra de backend.
 */
function toCredentials(identifier) {
  return looksLikeCPF(identifier)
    ? { cpf: onlyDigits(identifier) }
    : { email: normalizeEmail(identifier) }
}

export function login({ identifier, password }) {
  return apiRequest('/users/login', {
    method: 'POST',
    body: { ...toCredentials(identifier), password },
  })
}

export function register({ name, cpf, email, phoneNumber, password, passwordConfirmation }) {
  return apiRequest('/users', {
    method: 'POST',
    body: {
      name,
      cpf,
      email: normalizeEmail(email),
      phone_number: phoneNumber,
      password,
      password_confirmation: passwordConfirmation,
    },
  })
}

/**
 * "Continuar com o Google". `credential` é o token que o botão do Google
 * entrega; a API o confirma com o Google. Só com ele, a API entra na conta que
 * já existe ou responde `registration_required`. Com CPF e telefone junto, ela
 * cria a conta (o Google informa nome e e-mail, e nenhuma senha é pedida).
 */
export function loginWithGoogle({ credential, name, cpf, phoneNumber }) {
  const body = { credential }

  if (name) body.name = name
  if (cpf) body.cpf = cpf
  if (phoneNumber) body.phone_number = phoneNumber

  return apiRequest('/users/google', { method: 'POST', body })
}

/**
 * Pede um novo e-mail de verificação (a API manda pelo Resend). 200 com
 * `verified: true` se a conta já estava verificada; 503 (`email_unavailable`)
 * se o serviço de e-mail não respondeu; 429 se pediu demais.
 */
export function verifyEmailCode(token, code) {
  return apiRequest('/email/verify-code', { method: 'POST', token, body: { code } })
}

export function resendVerificationEmail(token) {

  return apiRequest('/email/resend', { method: 'POST', token })
}

export function logout(token) {


  return apiRequest('/users/logout', { method: 'POST', token })
}

/**
 * Usado para conferir, ao abrir a aplicação, se o token guardado no navegador
 * ainda vale. É a única rota protegida que um usuário comum sempre pode acessar.
 */
export function fetchUser(id, token) {
  return apiRequest(`/users/${id}`, { token })
}
