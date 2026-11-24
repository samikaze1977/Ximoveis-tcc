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

/** Teto de dígitos antes da vírgula (R$ 999.999.999.999), folgado para qualquer preço. */
const MONEY_MAX_DIGITS = 12

/**
 * O que a pessoa digita num campo de dinheiro vira o valor do formulário, que é
 * o número puro que a API espera ("159.000,5" → "159000.5"). Pontos são só o
 * separador de milhar da tela e são ignorados; a vírgula separa os centavos
 * (até dois). A vírgula recém-digitada fica ("159000.") para a tela mostrá-la.
 */
export function parseMoneyInput(text) {
  const clean = String(text ?? '').replace(/[^\d,]/g, '')
  const comma = clean.indexOf(',')
  const integer = (comma === -1 ? clean : clean.slice(0, comma)).replace(/,/g, '').replace(/^0+(?=\d)/, '').slice(0, MONEY_MAX_DIGITS)

  if (comma === -1) return integer

  const cents = clean.slice(comma + 1).replace(/,/g, '').slice(0, 2)

  return `${integer || '0'}.${cents}`
}

/** O valor do formulário na tela, já formatado: "159000.5" → "159.000,5". */
export function formatMoneyInput(value) {
  const text = String(value ?? '')

  if (text === '') return ''

  const [integer, cents] = text.split('.')
  const grouped = (integer || '0').replace(/\B(?=(\d{3})+(?!\d))/g, '.')

  return cents === undefined ? grouped : `${grouped},${cents}`
}
