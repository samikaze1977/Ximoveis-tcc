import { apiRequest } from './api'

/**
 * Favoritar exige conta: em todas as chamadas o token é obrigatório, e o dono
 * do favorito sai dele — nenhuma rota daqui recebe um id de usuário.
 */

/** Anúncios salvos pela conta, no mesmo formato que os cards da vitrine leem. */
export function fetchFavorites(token) {
  return apiRequest('/favorites', { token })
}

export function addFavorite(advertisementId, token) {
  return apiRequest('/favorites', {
    method: 'POST',
    body: { advertisement_id: advertisementId },
    token,
  })
}

export function removeFavorite(advertisementId, token) {
  return apiRequest(`/favorites/${advertisementId}`, { method: 'DELETE', token })
}
