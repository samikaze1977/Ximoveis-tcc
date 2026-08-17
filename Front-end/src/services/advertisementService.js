import { apiRequest } from './api'

/**
 * Vitrine pública: não envia token, porque a listagem é aberta.
 * `type` é 'Property' ou 'Service'; `businessType`, 'Sale' ou 'Rent'.
 */
export function fetchAdvertisements({ type, businessType, perPage } = {}) {
  const params = new URLSearchParams()

  if (type) params.set('type', type)
  if (businessType) params.set('business_type', businessType)
  if (perPage) params.set('per_page', String(perPage))

  const query = params.toString()

  return apiRequest(`/advertisements${query ? `?${query}` : ''}`)
}

/**
 * `payload` já vem como FormData porque o anúncio pode carregar uma imagem, e
 * um único formato de envio evita dois caminhos de código no formulário.
 */
export function createAdvertisement(payload, token) {
  return apiRequest('/advertisements', { method: 'POST', body: payload, token })
}

/** Alimenta o select de cidades do formulário de anúncio. */
export function fetchCities() {
  return apiRequest('/cities')
}

/** Anúncios da conta autenticada, incluindo os que não estão publicados. */
export function fetchMyAdvertisements(token) {
  return apiRequest('/advertisements/mine', { token })
}

/**
 * Página pública de detalhe. O token é opcional e só muda uma coisa: o contato
 * do anunciante, que a API não devolve para visitante anônimo.
 */
export function fetchAdvertisement(id, token) {
  return apiRequest(`/advertisements/${id}`, { token })
}

/** Forma completa para o formulário de edição; 403 se o anúncio não é seu. */
export function fetchAdvertisementForEdit(id, token) {
  return apiRequest(`/advertisements/${id}/edit`, { token })
}

/**
 * PHP não faz o parse de multipart em requisições PUT, então a edição vai como
 * POST com o método declarado no corpo — que é como o Laravel espera receber.
 */
export function updateAdvertisement(id, payload, token) {
  payload.append('_method', 'PUT')

  return apiRequest(`/advertisements/${id}`, { method: 'POST', body: payload, token })
}

export function deleteAdvertisement(id, token) {
  return apiRequest(`/advertisements/${id}`, { method: 'DELETE', token })
}
