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
 * `reason` (opcional) vai no aviso que o anunciante recebe no sino.
 */
export function updateReport(id, { status, advertisementStatus, reason = '' }, token) {
  const body = advertisementStatus ? { status, advertisement_status: advertisementStatus } : { status }

  if (advertisementStatus && reason.trim()) body.reason = reason.trim()

  return apiRequest(`/admin/reports/${id}`, { method: 'PATCH', body, token })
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

/** A ficha do usuário: anúncios, denúncias, advertências e a suspensão. */
export function fetchAdminUser(userId, token) {
  return apiRequest(`/admin/users/${userId}`, { token })
}

/** A advertência chega à pessoa como aviso no sino. */
export function warnUser(userId, reason, token) {
  return apiRequest(`/admin/users/${userId}/warnings`, { method: 'POST', body: { reason: reason.trim() }, token })
}

/** `days`: 7, 15 ou 30; `null` suspende sem prazo (até alguém reativar). */
export function suspendUser(userId, { days = null, reason }, token) {
  return apiRequest(`/admin/users/${userId}/suspension`, {
    method: 'POST',
    body: { days, reason: reason.trim() },
    token,
  })
}

export function unsuspendUser(userId, token) {
  return apiRequest(`/admin/users/${userId}/suspension`, { method: 'DELETE', token })
}

/** Exclusão imediata pela moderação; o motivo fica no histórico. */
export function deleteUserByAdmin(userId, reason, token) {
  return apiRequest(`/admin/users/${userId}`, { method: 'DELETE', body: { reason: reason.trim() }, token })
}

/** O histórico (auditoria) das ações da moderação; `action` filtra por tipo. */
export function fetchAuditLog({ action, page } = {}, token) {
  return apiRequest(withQuery('/admin/audit', { action, page }), { token })
}

/** Só o admin corrige o CPF; o histórico guarda o motivo, nunca o número. */
export function updateUserCpf(userId, { cpf, reason }, token) {
  return apiRequest(`/admin/users/${userId}/cpf`, {
    method: 'PATCH',
    body: { cpf: String(cpf ?? '').replace(/\D/g, ''), reason: reason.trim() },
    token,
  })
}
