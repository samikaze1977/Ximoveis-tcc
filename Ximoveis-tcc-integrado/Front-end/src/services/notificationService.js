import { apiRequest } from './api'

/** O sino do cabeçalho: as notificações da conta (as mais recentes) e quantas faltam ler. */
export function fetchNotifications(token) {
  return apiRequest('/notifications', { token })
}

export function markNotificationRead(id, token) {
  return apiRequest(`/notifications/${id}/read`, { method: 'POST', token })
}

export function markAllNotificationsRead(token) {
  return apiRequest('/notifications/read-all', { method: 'POST', token })
}

/** "agora", "há 5 min", "há 3 h", "há 2 dias" ou a data, para o horário de cada aviso. */
export function timeAgo(iso, now = Date.now()) {
  const time = new Date(iso).getTime()

  if (!Number.isFinite(time)) return ''

  const minutes = Math.floor((now - time) / 60000)

  if (minutes < 1) return 'agora'
  if (minutes < 60) return `há ${minutes} min`

  const hours = Math.floor(minutes / 60)

  if (hours < 24) return `há ${hours} h`

  const days = Math.floor(hours / 24)

  if (days < 7) return days === 1 ? 'há 1 dia' : `há ${days} dias`

  return new Date(time).toLocaleDateString('pt-BR')
}
