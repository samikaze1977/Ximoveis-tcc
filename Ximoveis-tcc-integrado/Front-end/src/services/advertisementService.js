import { apiRequest } from './api'

/**
 * Vitrine pública. O token é opcional e só muda o estado do coração: a
 * listagem em si é aberta.
 *
 * `query` já chega no vocabulário da API (`type`, `business_type`, `q`,
 * `property_type`, `rooms`, `min_price`, `max_price`, `category`) — quem monta
 * é utils/adFilters, que é onde os filtros da tela são traduzidos.
 */
export function fetchAdvertisements(query = {}, token) {
  const params = new URLSearchParams()

  // Chave sem valor é filtro não escolhido, e a API recusaria o vazio.
  Object.entries(query).forEach(([key, value]) => {
    if (value !== '' && value != null) params.set(key, String(value))
  })

  const search = params.toString()

  return apiRequest(`/advertisements${search ? `?${search}` : ''}`, { token })
}

/**
 * `payload` já vem como FormData porque o anúncio pode carregar uma imagem, e
 * um único formato de envio evita dois caminhos de código no formulário.
 */
export function createAdvertisement(payload, token) {
  return apiRequest('/advertisements', { method: 'POST', body: payload, token })
}

/** Cidades já cadastradas, com id. */
export function fetchCities() {
  return apiRequest('/cities')
}

/** Rua, bairro, cidade e UF de um CEP, para preencher o formulário. */
export function fetchAddressByCep(cep) {
  return apiRequest(`/location/cep/${encodeURIComponent(cep)}`)
}

/** Municípios oficiais da UF (IBGE), para as sugestões do campo cidade. */
export function fetchCitySuggestions(uf) {
  return apiRequest(`/location/cities?uf=${encodeURIComponent(uf)}`)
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

/**
 * Imóveis perto e serviços da região, para a página de detalhe. Devolve
 * `{ properties, services }` já no formato dos cards da vitrine.
 */
export function fetchRecommendations(id, token) {
  return apiRequest(`/advertisements/${id}/recommendations`, { token })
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

/** Na moderação, `reason` (opcional) vai no aviso ao dono; o dono apagando o próprio não manda. */
export function deleteAdvertisement(id, token, reason = '') {
  return apiRequest(`/advertisements/${id}`, {
    method: 'DELETE',
    ...(reason.trim() ? { body: { reason: reason.trim() } } : {}),
    token,
  })
}

/**
 * Onde o endereço digitado cai no mapa, para o passo "Ponto no mapa" abrir
 * perto do imóvel. Nada é gravado. 404: endereço não encontrado; 503: o
 * serviço de mapas não respondeu (o ponto pode ser posto à mão).
 */
export function geocodeAddress(address, token) {
  return apiRequest('/location/geocode', { method: 'POST', body: address, token })
}
