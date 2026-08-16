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
