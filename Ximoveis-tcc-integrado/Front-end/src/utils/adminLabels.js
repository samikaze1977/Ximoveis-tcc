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
