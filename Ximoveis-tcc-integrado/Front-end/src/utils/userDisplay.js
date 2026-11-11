/**
 * Quem não enviou foto de perfil aparece pelas iniciais do nome — a conta tem
 * `avatar_url`, mas nulo é o estado normal de quem nunca mexeu nisso. Estas
 * funções isolam essa derivação para que ela possa ser testada sem renderizar
 * componente.
 */

function words(fullName) {
  if (typeof fullName !== 'string') return []

  return fullName.trim().split(/\s+/).filter(Boolean)
}

export function firstName(fullName) {
  return words(fullName)[0] ?? ''
}

/**
 * Primeira letra do primeiro e do último nome ("Maria da Silva" → "MS"); só a
 * primeira quando há um nome único. Devolve string vazia quando não há nome,
 * caso em que a interface cai no ícone genérico em vez de exibir um quadrado
 * vazio.
 */
export function initials(fullName) {
  const parts = words(fullName)

  if (parts.length === 0) return ''

  const first = parts[0][0]
  const last = parts.length > 1 ? parts[parts.length - 1][0] : ''

  return `${first}${last}`.toLocaleUpperCase('pt-BR')
}
