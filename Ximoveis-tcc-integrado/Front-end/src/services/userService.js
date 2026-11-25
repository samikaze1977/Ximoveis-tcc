import { apiRequest } from './api'

/**
 * Dados da própria conta. A API exige ser dono (ou administrador) em todas
 * estas rotas, então o token é sempre obrigatório.
 */

/**
 * `payload` vai como FormData porque o perfil carrega a foto junto dos campos
 * de texto — um único envio, um único botão de salvar.
 *
 * O PHP não faz o parse de multipart em requisições PUT, então a edição sai
 * como POST com o método declarado no corpo, do jeito que o Laravel espera.
 */
export function updateProfile(id, payload, token) {
  payload.append('_method', 'PUT')

  return apiRequest(`/users/${id}`, { method: 'POST', body: payload, token })
}

/** Quantos imóveis e serviços a conta publicou e quantos anúncios ela salvou. */
export function fetchAccountSummary(id, token) {
  return apiRequest(`/users/${id}/summary`, { token })
}

/**
 * Exclusão da conta, em duas etapas: o código vai para o e-mail e, com ele
 * (e a senha, se a conta tiver), a exclusão é agendada para dali a 7 dias.
 * Nesse prazo os anúncios saem do ar e dá para cancelar.
 */
export function requestAccountDeletionCode(token) {
  return apiRequest('/account/deletion/code', { method: 'POST', token })
}

export function confirmAccountDeletion({ code, password }, token) {
  const body = { code: String(code ?? '').trim() }

  if (password) body.password = password

  return apiRequest('/account/deletion', { method: 'POST', body, token })
}

export function cancelAccountDeletion(token) {
  return apiRequest('/account/deletion', { method: 'DELETE', token })
}
