import { useCallback, useEffect, useState } from 'react'
import { Link } from 'react-router-dom'
import ModalOverlay from '../Modal/ModalOverlay'
import {
  deleteUserByAdmin,
  fetchAdminUser,
  suspendUser,
  unsuspendUser,
  updateUserCpf,
  warnUser,
} from '../../services/adminService'
import { isValidCPF } from '../../utils/validators'
import { maskCPF } from '../../utils/masks'
import { ApiError } from '../../services/api'
import { SUSPENSION_OPTIONS, adStatusLabel, isValidModerationReason, plural } from '../../utils/adminLabels'
import { formatDate } from './ListState'
import styles from './Admin.module.css'

const ACTIONS = {
  warn: {
    title: 'Advertir usuário',
    hint: 'A pessoa recebe o aviso no sino. A advertência fica registrada na ficha.',
    confirm: 'Enviar advertência',
  },
  suspend: {
    title: 'Suspender conta',
    hint: 'A pessoa é desconectada, não consegue entrar até o fim do prazo e os anúncios no ar saem da vitrine.',
    confirm: 'Suspender',
  },
  cpf: {
    title: 'Corrigir CPF',
    hint: 'Só a equipe troca o CPF. O histórico registra quem corrigiu e o motivo, nunca o número.',
    confirm: 'Salvar CPF',
  },
  delete: {
    title: 'Excluir conta',
    hint: 'A conta, os anúncios, as fotos e os favoritos são apagados na hora. Não dá para desfazer.',
    confirm: 'Excluir definitivamente',
  },
}

/**
 * Ficha do usuário para a moderação (Administração do TCC): dados, anúncios,
 * denúncias, advertências e as ações — advertir, suspender/reativar, excluir.
 *
 * Contas de administrador (e a própria) só podem ser vistas: a API recusa
 * as ações sobre elas, e a ficha nem mostra os botões.
 */
export default function UserProfileDialog({ userId, token, currentUserId, onClose, onChanged }) {
  const [profile, setProfile] = useState(null)
  const [loadError, setLoadError] = useState('')
  const [version, setVersion] = useState(0)
  const [mode, setMode] = useState(null) // null | 'warn' | 'suspend' | 'delete'
  const [reason, setReason] = useState('')
  const [days, setDays] = useState(7)
  const [confirmDelete, setConfirmDelete] = useState(false)
  const [newCpf, setNewCpf] = useState('')
  const [busy, setBusy] = useState(false)
  const [feedback, setFeedback] = useState({ kind: '', text: '' })

  useEffect(() => {
    let active = true

    fetchAdminUser(userId, token)
      .then((response) => {
        if (active) setProfile(response)
      })
      .catch((caught) => {
        if (active) setLoadError(caught instanceof ApiError ? caught.message : 'Não foi possível carregar a ficha.')
      })

    return () => {
      active = false
    }
  }, [userId, token, version])

  const close = useCallback(() => {
    if (!busy) onClose()
  }, [busy, onClose])

  function openAction(next) {
    setMode(next)
    setReason('')
    setDays(7)
    setConfirmDelete(false)
    setNewCpf('')
    setFeedback({ kind: '', text: '' })
  }

  async function run(action, { closeAfter = false } = {}) {
    setBusy(true)
    setFeedback({ kind: '', text: '' })

    try {
      const response = await action()
      onChanged?.()

      if (closeAfter) {
        onClose()
        return
      }

      setMode(null)
      setFeedback({ kind: 'ok', text: response?.message ?? 'Pronto.' })
      setVersion((current) => current + 1)
    } catch (caught) {
      setFeedback({
        kind: 'error',
        text: caught instanceof ApiError ? caught.message : 'Não foi possível concluir a ação.',
      })
    } finally {
      setBusy(false)
    }
  }

  function submit(event) {
    event.preventDefault()

    if (mode === 'warn') run(() => warnUser(userId, reason, token))
    if (mode === 'suspend') run(() => suspendUser(userId, { days, reason }, token))
    if (mode === 'delete') run(() => deleteUserByAdmin(userId, reason, token), { closeAfter: true })
    if (mode === 'cpf') run(() => updateUserCpf(userId, { cpf: newCpf, reason }, token))
  }

  const canModerate = profile && !profile.is_admin && profile.id !== currentUserId
  const reasonOk = isValidModerationReason(reason)
  const canSubmit = reasonOk && !busy && (mode !== 'delete' || confirmDelete) && (mode !== 'cpf' || isValidCPF(newCpf))

  return (
    <ModalOverlay onClose={close} labelledBy="user-profile-title">
      <div className={styles.profileCard}>
        <button type="button" className={styles.profileClose} onClick={close} aria-label="Fechar ficha">
          ×
        </button>

        {!profile && !loadError && <p className={styles.state}>Carregando...</p>}
        {loadError && (
          <p className={`${styles.state} ${styles.stateError}`} role="alert">
            {loadError}
          </p>
        )}

        {profile && (
          <>
            <header className={styles.profileHeader}>
              <h2 id="user-profile-title" className={styles.profileName}>
                {profile.name}
              </h2>
              <span className={styles.muted}>{profile.email}</span>
              {profile.phone_number && <span className={styles.muted}>{profile.phone_number}</span>}
              {profile.cpf_masked && <span className={styles.muted}>CPF {profile.cpf_masked}</span>}
              <div className={styles.profileBadges}>
                <span className={styles.badge}>Desde {formatDate(profile.created_at)}</span>
                {profile.is_admin && <span className={styles.badge}>Administrador</span>}
                {profile.suspended && <span className={`${styles.badge} ${styles.badgeAlert}`}>Suspensa</span>}
                {profile.deletion_scheduled_for && (
                  <span className={`${styles.badge} ${styles.badgeAlert}`}>
                    Exclusão agendada para {formatDate(profile.deletion_scheduled_for)}
                  </span>
                )}
              </div>
            </header>

            <dl className={styles.profileStats}>
              <div>
                <dt>Anúncios</dt>
                <dd>{profile.advertisements.length}</dd>
              </div>
              <div>
                <dt>Denúncias recebidas</dt>
                <dd>{profile.reports_received}</dd>
              </div>
              <div>
                <dt>Denúncias feitas</dt>
                <dd>{profile.reports_made}</dd>
              </div>
              <div>
                <dt>Advertências</dt>
                <dd>{profile.warnings.length}</dd>
              </div>
            </dl>

            {profile.suspended && (
              <div className={styles.profileNotice}>
                <strong>
                  Conta suspensa{' '}
                  {profile.suspended_until ? `até ${formatDate(profile.suspended_until)}` : 'sem prazo'}
                </strong>
                {profile.suspension_reason && <span>Motivo: {profile.suspension_reason}</span>}
              </div>
            )}

            {feedback.text && !mode && (
              <p
                className={`${styles.profileFeedback} ${feedback.kind === 'error' ? styles.stateError : styles.stateOk}`}
                role={feedback.kind === 'error' ? 'alert' : 'status'}
              >
                {feedback.text}
              </p>
            )}

            {canModerate && !mode && (
              <div className={styles.profileActions}>
                <button type="button" className={styles.ghostButton} onClick={() => openAction('warn')}>
                  Advertir
                </button>
                {profile.suspended ? (
                  <button
                    type="button"
                    className={styles.primaryButton}
                    disabled={busy}
                    onClick={() => run(() => unsuspendUser(userId, token))}
                  >
                    {busy ? 'Reativando...' : 'Reativar conta'}
                  </button>
                ) : (
                  <button type="button" className={styles.dangerButton} onClick={() => openAction('suspend')}>
                    Suspender
                  </button>
                )}
                <button type="button" className={styles.ghostButton} onClick={() => openAction('cpf')}>
                  Corrigir CPF
                </button>
                <button type="button" className={styles.dangerButton} onClick={() => openAction('delete')}>
                  Excluir conta
                </button>
              </div>
            )}

            {!canModerate && (
              <p className={styles.profileHint}>
                {profile.id === currentUserId
                  ? 'Esta é a sua conta: as ações da moderação não se aplicam a ela.'
                  : 'Conta de administrador: remova o acesso de admin antes de advertir, suspender ou excluir.'}
              </p>
            )}

            {mode && (
              <form className={styles.profileForm} onSubmit={submit}>
                <h3 className={styles.profileSection}>{ACTIONS[mode].title}</h3>
                <p className={styles.profileHint}>{ACTIONS[mode].hint}</p>

                {mode === 'cpf' && (
                  <label className={styles.field}>
                    <span className={styles.fieldLabel}>CPF correto</span>
                    <input
                      className={styles.input}
                      inputMode="numeric"
                      value={newCpf}
                      placeholder="000.000.000-00"
                      onChange={(event) => setNewCpf(maskCPF(event.target.value))}
                    />
                    {newCpf.replace(/\D/g, '').length === 11 && !isValidCPF(newCpf) && (
                      <span className={styles.muted}>CPF inválido: confira os números.</span>
                    )}
                  </label>
                )}

                {mode === 'suspend' && (
                  <label className={styles.field}>
                    <span className={styles.fieldLabel}>Prazo</span>
                    <select
                      className={styles.select}
                      value={days === null ? '' : String(days)}
                      onChange={(event) => setDays(event.target.value === '' ? null : Number(event.target.value))}
                    >
                      {SUSPENSION_OPTIONS.map((option) => (
                        <option key={option.label} value={option.value === null ? '' : String(option.value)}>
                          {option.label}
                        </option>
                      ))}
                    </select>
                  </label>
                )}

                <label className={styles.reasonField}>
                  <span className={styles.fieldLabel}>Motivo (obrigatório, a pessoa vê)</span>
                  <textarea
                    className={styles.reasonInput}
                    value={reason}
                    maxLength={300}
                    rows={3}
                    placeholder="Ex.: anúncios com fotos de outro imóvel."
                    onChange={(event) => setReason(event.target.value)}
                  />
                  <span className={styles.muted}>{reason.trim().length}/300 · mínimo de 5 caracteres</span>
                </label>

                {mode === 'delete' && (
                  <label className={styles.checkField}>
                    <input
                      type="checkbox"
                      checked={confirmDelete}
                      onChange={(event) => setConfirmDelete(event.target.checked)}
                    />
                    Entendo que a exclusão é definitiva.
                  </label>
                )}

                {feedback.kind === 'error' && (
                  <p className={`${styles.profileFeedback} ${styles.stateError}`} role="alert">
                    {feedback.text}
                  </p>
                )}

                <div className={styles.profileActions}>
                  <button type="button" className={styles.ghostButton} disabled={busy} onClick={() => openAction(null)}>
                    Cancelar
                  </button>
                  <button
                    type="submit"
                    className={mode === 'warn' ? styles.primaryButton : styles.dangerButton}
                    disabled={!canSubmit}
                  >
                    {busy ? 'Enviando...' : ACTIONS[mode].confirm}
                  </button>
                </div>
              </form>
            )}

            <h3 className={styles.profileSection}>Anúncios</h3>
            {profile.advertisements.length === 0 ? (
              <p className={styles.profileHint}>Nenhum anúncio.</p>
            ) : (
              <ul className={styles.profileList}>
                {profile.advertisements.map((ad) => (
                  <li key={ad.id}>
                    <Link to={`/anuncio/${ad.id}`} onClick={close}>
                      #{ad.id} · {ad.title}
                    </Link>
                    <span className={styles.badge}>{adStatusLabel(ad.status)}</span>
                  </li>
                ))}
              </ul>
            )}

            <h3 className={styles.profileSection}>
              Advertências {profile.warnings.length > 0 && `(${plural(profile.warnings.length, 'registro', 'registros')})`}
            </h3>
            {profile.warnings.length === 0 ? (
              <p className={styles.profileHint}>Nenhuma advertência.</p>
            ) : (
              <ul className={styles.profileList}>
                {profile.warnings.map((warning) => (
                  <li key={warning.id} className={styles.profileWarning}>
                    <span>{warning.reason}</span>
                    <span className={styles.muted}>
                      {formatDate(warning.created_at)}
                      {warning.admin ? ` · por ${warning.admin}` : ''}
                    </span>
                  </li>
                ))}
              </ul>
            )}
          </>
        )}
      </div>
    </ModalOverlay>
  )
}
