/**
 * Vocabulário do painel administrativo. Os valores são os dos enums da API
 * (ReportStatus, AdvertisementStatus); os rótulos são decisão da interface.
 */

/** Os códigos aceitos pela API (ReportsController::REASONS). */
export const REPORT_REASONS = [
  { value: 'fake', label: 'Anúncio falso ou enganoso' },
  { value: 'duplicated', label: 'Anúncio duplicado' },
  { value: 'inappropriate', label: 'Conteúdo inapropriado' },
  { value: 'scam', label: 'Tentativa de golpe' },
  { value: 'wrong-info', label: 'Informações incorretas' },
  { value: 'spam', label: 'Spam' },
  { value: 'other', label: 'Outro motivo' },
]

export const REPORT_STATUSES = [
  { value: 'Pending', label: 'Pendente' },
  { value: 'Analysis', label: 'Em análise' },
  { value: 'Appropriate', label: 'Procedente' },
  { value: 'Unfounded', label: 'Improcedente' },
  { value: 'Closed', label: 'Encerrada' },
]

/**
 * Todos os status que a moderação enxerga. O formulário do dono (AD_STATUSES,
 * em adForm.js) oferece só três: pendente e reprovado são decisão da moderação.
 */
export const ADMIN_AD_STATUSES = [
  { value: 'Active', label: 'Publicado' },
  { value: 'Pending', label: 'Pendente' },
  { value: 'Paused', label: 'Pausado' },
  { value: 'Rejected', label: 'Reprovado' },
  { value: 'Closed', label: 'Encerrado' },
  { value: 'Sketch', label: 'Rascunho' },
]

function labelIn(list, value) {
  return list.find((item) => item.value === value)?.label ?? value ?? '—'
}

export const reportReasonLabel = (value) => labelIn(REPORT_REASONS, value)
export const reportStatusLabel = (value) => labelIn(REPORT_STATUSES, value)
export const adStatusLabel = (value) => labelIn(ADMIN_AD_STATUSES, value)

/** A denúncia ainda pede ação enquanto está pendente ou em análise. */
export function isReportOpen(status) {
  return status === 'Pending' || status === 'Analysis'
}

/** "3 anúncios", "1 anúncio" — o painel mostra contagens em vários lugares. */
export function plural(count, singular, pluralForm) {
  return `${count} ${count === 1 ? singular : pluralForm}`
}

/** Tipos de ação do histórico da moderação (mesmas chaves da API). */
export const AUDIT_ACTIONS = [
  { value: 'advertisement_deleted', label: 'Excluiu anúncio' },
  { value: 'advertisement_status', label: 'Mudou a situação do anúncio' },
  { value: 'report_decided', label: 'Decidiu denúncia' },
  { value: 'user_warned', label: 'Advertiu usuário' },
  { value: 'user_suspended', label: 'Suspendeu conta' },
  { value: 'user_unsuspended', label: 'Reativou conta' },
  { value: 'user_deleted', label: 'Excluiu conta' },
  { value: 'admin_granted', label: 'Concedeu acesso de admin' },
  { value: 'admin_revoked', label: 'Removeu acesso de admin' },
  { value: 'user_cpf_changed', label: 'Corrigiu CPF' },
]

/** Prazos de suspensão aceitos pela API; `null` = sem prazo. */
export const SUSPENSION_OPTIONS = [
  { value: 7, label: '7 dias' },
  { value: 15, label: '15 dias' },
  { value: 30, label: '30 dias' },
  { value: null, label: 'Sem prazo (até reativar)' },
]

/** Motivo da moderação: obrigatório, de 5 a 300 caracteres (como na API). */
export function isValidModerationReason(reason) {
  const length = (reason ?? '').trim().length
  return length >= 5 && length <= 300
}
