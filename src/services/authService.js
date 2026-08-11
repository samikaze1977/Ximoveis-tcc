import { apiRequest, ApiError } from './api'
import { isValidEmail, looksLikeCPF, normalizeEmail } from '../utils/validators'
import { onlyDigits } from '../utils/masks'

/**
 * A tela oferece um único campo de identificação; a API espera `email`, `cpf`
 * **ou** `username` (login administrativo, ex.: conta padrão "admin").
 * Traduzir aqui mantém o formulário sem regra de backend.
 */
function toCredentials(identifier) {
  const trimmed = identifier.trim()

  if (looksLikeCPF(trimmed)) return { cpf: onlyDigits(trimmed) }
  if (isValidEmail(trimmed)) return { email: normalizeEmail(trimmed) }
  return { username: trimmed }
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

export function logout(token) {
  return apiRequest('/users/logout', { method: 'POST', token })
}

/**
 * O backend atual não devolve o usuário logado nem uma rota "/me": login e
 * cadastro só respondem com o token. `GET /users` também não tem uma rota
 * dedicada para isso, mas o próprio controller checa admin antes de listar,
 * então reaproveitamos essa checagem para descobrir se o token é de admin —
 * e, de quebra, para confirmar que o token ainda é válido (401 vs 403).
 */
export async function checkIsAdmin(token) {
  try {
    await apiRequest('/users', { token })
    return true
  } catch (error) {
    if (error instanceof ApiError && error.status === 403) return false
    throw error
  }
}
