const EMAIL_REGEX = /^[^\s@]+@[^\s@]+\.[^\s@]+$/

/**
 * O backend grava e compara o e-mail em minúsculas. Normalizar antes de enviar
 * evita que "Maria@X.com" crie uma conta que o login depois não encontra.
 */
export function normalizeEmail(value) {
  return value.trim().toLowerCase()
}

export function isValidEmail(value) {
  return EMAIL_REGEX.test(value.trim())
}

/**
 * O `required` do Laravel considera ausente uma senha só de espaços, então o
 * formulário precisa recusá-la antes do envio — caso contrário o erro só
 * aparece como alerta genérico depois do POST.
 */
export function isValidPassword(value, minLength = 8) {
  return value.trim().length > 0 && value.length >= minLength
}

/**
 * O bcrypt, usado pela API para guardar a senha, ignora tudo o que passa de 72
 * bytes. Sem este teto o usuário escolheria uma senha longa e receberia, sem
 * ser avisado, uma senha cortada. A conta é em bytes porque é o byte que o
 * bcrypt corta: uma letra acentuada ocupa dois.
 */
export const PASSWORD_MAX_BYTES = 72

export function isPasswordTooLong(value) {
  return new TextEncoder().encode(value).length > PASSWORD_MAX_BYTES
}

function cpfCheckDigits(digits) {
  const calcDigit = (base) => {
    let sum = 0
    let weight = base.length + 1
    for (const digit of base) {
      sum += Number(digit) * weight
      weight -= 1
    }
    const remainder = (sum * 10) % 11
    return remainder === 10 ? 0 : remainder
  }

  const firstNine = digits.slice(0, 9)
  const digit1 = calcDigit(firstNine)
  const digit2 = calcDigit(firstNine + digit1)
  return `${digit1}${digit2}`
}

export function isValidCPF(value) {
  const digits = value.replace(/\D/g, '')

  if (digits.length !== 11) return false
  if (/^(\d)\1{10}$/.test(digits)) return false

  return digits.slice(9) === cpfCheckDigits(digits)
}

/**
 * A tela de login aceita e-mail ou CPF no mesmo campo. Só há duas formas
 * possíveis, então a decisão é: onze dígitos e nenhum "@" significa CPF.
 */
export function looksLikeCPF(value) {
  return !value.includes('@') && value.replace(/\D/g, '').length === 11
}
