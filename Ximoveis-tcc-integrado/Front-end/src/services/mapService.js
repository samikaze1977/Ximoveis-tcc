import { apiRequest } from './api'

/**
 * Página "Mapa". Dois pedidos separados para o mapa não pesar: a lista leve
 * com só os pontos, e o resumo de quem o usuário clicar.
 */

/** Todos os imóveis ativos com localização: { id, lat, lng, price, approximate }. */
export function fetchMapPoints() {
  return apiRequest('/map/points')
}

/** Dados do card de prévia (foto, título, preço...) dos anúncios pedidos. */
export function fetchMapSummaries(ids) {
  return apiRequest(`/map/summaries?ids=${ids.join(',')}`)
}
