import { apiRequest } from './api'

/**
 * Denúncia de anúncio. Exige conta: quem denuncia sai do token, e a API recusa
 * (409) uma segunda denúncia da mesma pessoa enquanto a anterior estiver aberta.
 */
export function createReport({ advertisementId, reason, details }, token) {
  return apiRequest('/reports', {
    method: 'POST',
    body: { advertisement_id: advertisementId, reason, details },
    token,
  })
}
