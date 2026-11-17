export function maskCPF(value) {
  return value
    .replace(/\D/g, '')
    .slice(0, 11)
    .replace(/(\d{3})(\d)/, '$1.$2')
    .replace(/(\d{3})(\d)/, '$1.$2')
    .replace(/(\d{3})(\d{1,2})$/, '$1-$2')
}

/**
 * Celular tem 9 dígitos depois do DDD e o hífen cai antes dos quatro últimos;
 * fixo tem 8, e o hífen sobe uma casa. Uma regra fixa de 5 dígitos formatava
 * "1133334444" como "(11) 33334-444".
 */
export function maskPhone(value) {
  const digits = value.replace(/\D/g, '').slice(0, 11)

  if (digits.length <= 2) return digits

  const areaCode = digits.slice(0, 2)
  const subscriber = digits.slice(2)
  const prefixLength = subscriber.length > 8 ? 5 : 4

  if (subscriber.length <= prefixLength) return `(${areaCode}) ${subscriber}`

  return `(${areaCode}) ${subscriber.slice(0, prefixLength)}-${subscriber.slice(prefixLength)}`
}

/**
 * As máscaras existem só para leitura humana. A API grava CPF em `char(11)` e
 * compara telefone por igualdade, então tudo precisa ser enviado sem formatação.
 */
export function onlyDigits(value) {
  return value.replace(/\D/g, '')
}

/**
 * O wa.me exige o número com o código do país. O cadastro guarda DDD + número
 * (10 ou 11 dígitos); sem o 55 o WhatsApp abriria a conversa com outro país.
 */
export function whatsappNumber(value) {
  const digits = onlyDigits(value ?? '')

  return digits.length === 10 || digits.length === 11 ? `55${digits}` : digits
}
