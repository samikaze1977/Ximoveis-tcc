import { useState } from 'react'
import ModalOverlay from '../Modal/ModalOverlay'
import { ShieldIcon } from '../icons/Icons'
import { useAuth } from '../../context/AuthContext'
import { createReport } from '../../services/reportService'
import { ApiError } from '../../services/api'
import styles from './ReportDialog.module.css'

/** Os valores são os códigos aceitos pela API (ReportsController::REASONS). */
const REPORT_REASONS = [
  { value: 'fake', label: 'Anúncio falso ou enganoso' },
  { value: 'duplicated', label: 'Anúncio duplicado' },
  { value: 'inappropriate', label: 'Conteúdo inapropriado' },
  { value: 'scam', label: 'Tentativa de golpe' },
  { value: 'wrong-info', label: 'Informações incorretas' },
  { value: 'spam', label: 'Spam' },
  { value: 'other', label: 'Outro motivo' },
]

const MIN_DETAILS_LENGTH = 10
const MAX_DETAILS_LENGTH = 1000

function validate({ reason, details }) {
  const errors = {}

  if (!reason) errors.reason = 'Selecione o motivo da denúncia.'
  if (details.trim().length < MIN_DETAILS_LENGTH) {
    errors.details = 'Conte um pouco mais: pelo menos 10 caracteres.'
  }

  return errors
}

/**
 * Denúncia de anúncio. Antes a tela dizia "Denúncia Realizada!" sem enviar
 * nada; agora o sucesso só aparece depois que a API confirma a gravação.
 *
 * O e-mail deixou de ser pedido: denunciar exige conta, e quem denuncia sai do
 * token. Um campo de e-mail solto sugeria um canal de resposta que não existe.
 */
export default function ReportDialog({ property, onClose }) {
  const { accessToken } = useAuth()
  const [reason, setReason] = useState('')
  const [details, setDetails] = useState('')
  const [fieldErrors, setFieldErrors] = useState({})
  const [formError, setFormError] = useState('')
  const [isSubmitting, setIsSubmitting] = useState(false)
  const [isSubmitted, setIsSubmitted] = useState(false)

  async function handleSubmit(event) {
    event.preventDefault()

    const errors = validate({ reason, details })

    if (Object.keys(errors).length > 0) {
      setFieldErrors(errors)
      setFormError('')
      return
    }

    setIsSubmitting(true)
    setFieldErrors({})
    setFormError('')

    try {
      await createReport(
        { advertisementId: property.id, reason, details: details.trim() },
        accessToken,
      )
      setIsSubmitted(true)
    } catch (caught) {
      if (caught instanceof ApiError) {
        setFieldErrors(caught.fieldErrors)

        // Motivo e descrição têm lugar no formulário; o resto — anúncio fora do
        // ar, denúncia já aberta, o próprio anúncio — só cabe no aviso geral.
        const inline = caught.fieldErrors.reason || caught.fieldErrors.details
        setFormError(inline ? '' : caught.message)
      } else {
        setFormError('Não foi possível enviar a denúncia. Tente novamente.')
      }
    } finally {
      setIsSubmitting(false)
    }
  }

  if (isSubmitted) {
    return (
      <ModalOverlay onClose={onClose} labelledBy="report-success-title">
        <div className={styles.card}>
          <div className={styles.successIconWrap}>
            <svg
              className={styles.successIcon}
              viewBox="0 0 24 24"
              fill="none"
              stroke="currentColor"
              strokeWidth="2"
            >
              <path strokeLinecap="round" strokeLinejoin="round" d="M5 13l4 4L19 7" />
            </svg>
          </div>
          <h3 id="report-success-title" className={styles.successTitle}>
            Denúncia enviada
          </h3>
          <p className={styles.successText}>
            Nossa equipe vai analisar o anúncio. O anunciante não é informado de quem fez a
            denúncia.
          </p>
          <button type="button" className={styles.okButton} onClick={onClose}>
            OK
          </button>
        </div>
      </ModalOverlay>
    )
  }

  return (
    <ModalOverlay onClose={onClose} labelledBy="report-dialog-title">
      <div className={styles.card}>
        <div className={styles.header}>
          <span className={styles.headerIconWrap}>
            <ShieldIcon className={styles.headerIcon} />
          </span>
          <h2 id="report-dialog-title" className={styles.title}>
            Denunciar Anúncio
          </h2>
          <p className={styles.subtitle}>Ajude-nos a manter a plataforma segura</p>
        </div>

        <form className={styles.form} onSubmit={handleSubmit} noValidate>
          <div className={styles.field}>
            <label className={styles.label} htmlFor="report-reason">
              Motivo da Denúncia<span className={styles.required}>*</span>
            </label>
            <select
              id="report-reason"
              className={`${styles.select} ${fieldErrors.reason ? styles.invalid : ''}`}
              value={reason}
              onChange={(event) => {
                setReason(event.target.value)
                setFieldErrors((current) => ({ ...current, reason: undefined }))
              }}
              aria-invalid={Boolean(fieldErrors.reason)}
              aria-describedby={fieldErrors.reason ? 'report-reason-error' : undefined}
            >
              <option value="">Selecione o motivo</option>
              {REPORT_REASONS.map((option) => (
                <option key={option.value} value={option.value}>
                  {option.label}
                </option>
              ))}
            </select>
            {fieldErrors.reason && (
              <span id="report-reason-error" className={styles.fieldError} role="alert">
                {fieldErrors.reason}
              </span>
            )}
          </div>

          <div className={styles.field}>
            <label className={styles.label} htmlFor="report-description">
              Descrição<span className={styles.required}>*</span>
            </label>
            <textarea
              id="report-description"
              className={`${styles.textarea} ${fieldErrors.details ? styles.invalid : ''}`}
              rows={4}
              maxLength={MAX_DETAILS_LENGTH}
              placeholder="Descreva o problema encontrado no anúncio..."
              value={details}
              onChange={(event) => {
                setDetails(event.target.value)
                setFieldErrors((current) => ({ ...current, details: undefined }))
              }}
              aria-invalid={Boolean(fieldErrors.details)}
              aria-describedby={fieldErrors.details ? 'report-description-error' : undefined}
            />
            {fieldErrors.details && (
              <span id="report-description-error" className={styles.fieldError} role="alert">
                {fieldErrors.details}
              </span>
            )}
          </div>

          <div className={styles.infoBox}>
            <ShieldIcon className={styles.infoIcon} />
            <div>
              <p className={styles.infoTitle}>Sua identidade fica protegida</p>
              <p className={styles.infoText}>
                O anunciante não fica sabendo quem denunciou. Analisaremos o anúncio e tomaremos
                as medidas necessárias.
              </p>
            </div>
          </div>

          {formError && (
            <p className={styles.formError} role="alert">
              {formError}
            </p>
          )}

          <div className={styles.actions}>
            <button type="button" className={styles.cancelButton} onClick={onClose}>
              Cancelar
            </button>
            <button type="submit" className={styles.submitButton} disabled={isSubmitting}>
              {isSubmitting ? 'Enviando...' : 'Enviar Denúncia'}
            </button>
          </div>
        </form>
      </div>
    </ModalOverlay>
  )
}
