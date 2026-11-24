import { apiRequest } from './api'

/**
 * Painel administrativo (/api/admin/*). Todas as rotas exigem o token de
 * administrador; com o de usuário comum a API responde 403.
 */

/** Monta a query string sem os filtros vazios: `?status=` filtraria por "". */
function withQuery(path, params = {}) {
  const query = new URLSearchParams(
    Object.entries(params).filter(([, value]) => value !== undefined && value !== null && value !== ''),
  ).toString()

  return query ? `${path}?${query}` : path
}

export function fetchOverview(token) {
  return apiRequest('/admin/overview', { token })
}

/** `status` aceita 'open' (pendentes + em análise, o padrão da API) ou um status específico. */
export function fetchReports({ status, page } = {}, token) {
  return apiRequest(withQuery('/admin/reports', { status, page }), { token })
}

/**
 * `advertisementStatus` é opcional: com ele a decisão da denúncia também muda
 * a situação do anúncio (ex.: procedente + reprovado), numa operação só.
 */
export function updateReport(id, { status, advertisementStatus }, token) {
  return apiRequest(`/admin/reports/${id}`, {
    method: 'PATCH',
    body: advertisementStatus ? { status, advertisement_status: advertisementStatus } : { status },
    token,
  })
}

/**
 * `search` aceita título, cidade, bairro, endereço, CEP, anunciante (nome ou
 * e-mail) ou o nº do anúncio; `type` é Property/Service; `reported` traz só os
 * que têm denúncia aberta.
 */
export function fetchAdminAdvertisements({ status, search, type, reported, page } = {}, token) {
  return apiRequest(
    withQuery('/admin/advertisements', { status, search, type, reported: reported ? 1 : '', page }),
    { token },
  )
}

/** `reason` (opcional) vai junto no aviso que o dono recebe no sino. */
export function updateAdvertisementStatus(id, status, token, reason = '') {
  return apiRequest(`/admin/advertisements/${id}/status`, {
    method: 'PATCH',
    body: reason.trim() ? { status, reason: reason.trim() } : { status },
    token,
  })
}

export function fetchAdminUsers({ search, page } = {}, token) {
  return apiRequest(withQuery('/admin/users', { search, page }), { token })
}

export function grantAdmin(userId, token) {
  return apiRequest(`/admin/users/${userId}/admin`, { method: 'POST', token })
}

export function revokeAdmin(userId, token) {
  return apiRequest(`/admin/users/${userId}/admin`, { method: 'DELETE', token })
}
