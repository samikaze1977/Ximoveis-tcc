import { useState } from 'react'
import ModalOverlay from '../Modal/ModalOverlay'
import { ShieldIcon, MailIcon } from '../icons/Icons'
import styles from './ReportDialog.module.css'

const REPORT_REASONS = [
  { value: 'fake', label: 'Anúncio falso ou enganoso' },
  { value: 'duplicated', label: 'Anúncio duplicado' },
  { value: 'inappropriate', label: 'Conteúdo inapropriado' },
  { value: 'scam', label: 'Tentativa de golpe' },
  { value: 'wrong-info', label: 'Informações incorretas' },
  { value: 'spam', label: 'Spam' },
  { value: 'other', label: 'Outro motivo' },
]

export default function ReportDialog({ property, onClose }) {
  const [reason, setReason] = useState('')
  const [description, setDescription] = useState('')
  const [email, setEmail] = useState('')
  const [isSubmitted, setIsSubmitted] = useState(false)

  function handleSubmit(event) {
    event.preventDefault()

    // TODO: integrar com API — enviar denúncia (ad: property.id, reason, description, reporterEmail: email)
    setIsSubmitted(true)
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
            Denúncia Realizada!
          </h3>
          <p className={styles.successText}>Sua denúncia foi enviada com sucesso. Aguarde o retorno por e-mail.</p>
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
              className={styles.select}
              value={reason}
              onChange={(event) => setReason(event.target.value)}
              required
            >
              <option value="">Selecione o motivo</option>
              {REPORT_REASONS.map((option) => (
                <option key={option.value} value={option.value}>
                  {option.label}
                </option>
              ))}
            </select>
          </div>

          <div className={styles.field}>
            <label className={styles.label} htmlFor="report-description">
              Descrição<span className={styles.required}>*</span>
            </label>
            <textarea
              id="report-description"
              className={styles.textarea}
              rows={4}
              placeholder="Descreva o problema encontrado no anúncio..."
              value={description}
              onChange={(event) => setDescription(event.target.value)}
              required
            />
          </div>

          <div className={styles.field}>
            <label className={styles.label} htmlFor="report-email">
              Seu E-mail<span className={styles.required}>*</span>
            </label>
            <div className={styles.inputWrap}>
              <MailIcon className={styles.inputIcon} />
              <input
                id="report-email"
                type="email"
                className={styles.input}
                placeholder="seu@email.com"
                value={email}
                onChange={(event) => setEmail(event.target.value)}
                required
              />
            </div>
            <p className={styles.hint}>Enviaremos atualizações sobre sua denúncia para este e-mail</p>
          </div>

          <div className={styles.infoBox}>
            <ShieldIcon className={styles.infoIcon} />
            <div>
              <p className={styles.infoTitle}>Suas informações estão seguras</p>
              <p className={styles.infoText}>
                Todas as denúncias são anônimas e tratadas com confidencialidade. Analisaremos sua denúncia e
                tomaremos as medidas necessárias.
              </p>
            </div>
          </div>

          <div className={styles.actions}>
            <button type="button" className={styles.cancelButton} onClick={onClose}>
              Cancelar
            </button>
            <button type="submit" className={styles.submitButton}>
              Enviar Denúncia
            </button>
          </div>
        </form>
      </div>
    </ModalOverlay>
  )
}
