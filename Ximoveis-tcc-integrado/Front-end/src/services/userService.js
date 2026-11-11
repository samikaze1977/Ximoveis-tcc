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
