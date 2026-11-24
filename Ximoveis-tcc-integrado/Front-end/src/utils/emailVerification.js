/**
 * Regras da verificação de e-mail que não dependem de tela, para testar sem
 * navegador.
 */

export const CODE_LENGTH = 6

/** Só os dígitos do que foi digitado ou colado ("123 456" vira "123456"), até 6. */
export function normalizeCode(value) {
  return String(value ?? '').replace(/\D/g, '').slice(0, CODE_LENGTH)
}

export function isCompleteCode(value) {
  return normalizeCode(value).length === CODE_LENGTH
}

/** A conta está com o e-mail verificado? (o back-end manda `email_verified_at`) */
export function isEmailVerified(user) {
  return Boolean(user?.email_verified_at)
}

/**
 * O resultado que o link do e-mail deixa na barra de endereço
 * (`/?email_verificado=1` ou `=0`): 'ok', 'invalido' ou null (nada a mostrar).
 */
export function verificationResult(search) {
  const value = new URLSearchParams(search).get('email_verificado')

  if (value === '1') return 'ok'
  if (value === '0') return 'invalido'

  return null
}

export const VERIFICATION_MESSAGES = {
  ok: 'E-mail verificado! Obrigado por confirmar.',
  invalido:
    'Este link de verificação não vale mais (venceu ou já foi trocado). Entre na sua conta e peça um novo em Perfil.',
}
