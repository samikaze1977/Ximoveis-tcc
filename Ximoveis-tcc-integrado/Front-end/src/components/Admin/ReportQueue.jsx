import { useCallback, useState } from 'react'
import { Link } from 'react-router-dom'
import { fetchReports, updateReport } from '../../services/adminService'
import { ApiError } from '../../services/api'
import {
  REPORT_STATUSES,
  adStatusLabel,
  isReportOpen,
  reportReasonLabel,
  reportStatusLabel,
} from '../../utils/adminLabels'
import ConfirmDialog from './ConfirmDialog'
import ReasonField from './ReasonField'
import { ListStatus, Pager, formatDate } from './ListState'
import useAdminList from './useAdminList'
import styles from './Admin.module.css'

const FILTERS = [{ value: 'open', label: 'Abertas (pendentes e em análise)' }, ...REPORT_STATUSES]

/**
 * Fila de denúncias (RF022), por ordem de chegada. A decisão "procedente e
 * reprovar" tira o anúncio do ar junto; por ser a única que afeta o anunciante,
 * é também a única que pede confirmação.
 */
export default function ReportQueue({ token }) {
  const [filter, setFilter] = useState('open')
  const [busyId, setBusyId] = useState(null)
  const [actionError, setActionError] = useState('')
  const [pendingTakedown, setPendingTakedown] = useState(null)
  // motivo que o anunciante recebe no sino ao ter o anúncio reprovado
  const [reason, setReason] = useState('')

  const load = useCallback(
    (page) => fetchReports({ status: filter, page }, token),
    [filter, token],
  )
  const list = useAdminList(load, 'Não foi possível carregar as denúncias.')

  async function decide(report, status, advertisementStatus, takedownReason = '') {
    setBusyId(report.id)
    setActionError('')

    try {
      await updateReport(report.id, { status, advertisementStatus, reason: takedownReason }, token)
      setPendingTakedown(null)
      list.reload()
    } catch (caught) {
      setActionError(caught instanceof ApiError ? caught.message : 'Não foi possível atualizar a denúncia.')
    } finally {
      setBusyId(null)
    }
  }

  return (
    <div>
      <div className={styles.toolbar}>
        <label className={styles.field}>
          <span className={styles.fieldLabel}>Mostrar</span>
          <select className={styles.select} value={filter} onChange={(event) => setFilter(event.target.value)}>
            {FILTERS.map(({ value, label }) => (
              <option key={value} value={value}>
                {label}
              </option>
            ))}
          </select>
        </label>
        {list.status === 'ready' && <span className={styles.count}>{list.total} no total</span>}
      </div>

      {actionError && !pendingTakedown && (
        <p className={`${styles.state} ${styles.stateError}`} role="alert">
          {actionError}
        </p>
      )}

      <ListStatus list={list} emptyMessage="Nenhuma denúncia nesta situação." />

      {list.status === 'ready' && list.items.length > 0 && (
        <ul className={styles.cards}>
          {list.items.map((report) => {
            const ad = report.advertisement
            const busy = busyId === report.id

            return (
              <li key={report.id} className={styles.card}>
                <div className={styles.cardHeader}>
                  <strong className={styles.cardTitle}>{reportReasonLabel(report.reason)}</strong>
                  <span className={styles.badge}>{reportStatusLabel(report.status)}</span>
                </div>

                <p className={styles.details}>{report.details}</p>

                <dl className={styles.meta}>
                  <div>
                    <dt>Anúncio</dt>
                    <dd>
                      {ad ? (
                        <>
                          <Link to={`/anuncio/${ad.id}`}>{ad.title}</Link> · {adStatusLabel(ad.status)}
                        </>
                      ) : (
                        'Anúncio removido'
                      )}
                    </dd>
                  </div>
                  <div>
                    <dt>Anunciante</dt>
                    <dd>{ad?.owner?.name ?? '—'}</dd>
                  </div>
                  <div>
                    <dt>Denunciado por</dt>
                    <dd>{report.reporter ? `${report.reporter.name} (${report.reporter.email})` : '—'}</dd>
                  </div>
                  <div>
                    <dt>Recebida em</dt>
                    <dd>{formatDate(report.created_at)}</dd>
                  </div>
                </dl>

                {isReportOpen(report.status) && (
                  <div className={styles.actions}>
                    {report.status === 'Pending' && (
                      <button
                        type="button"
                        className={styles.ghostButton}
                        disabled={busy}
                        onClick={() => decide(report, 'Analysis')}
                      >
                        Iniciar análise
                      </button>
                    )}
                    <button
                      type="button"
                      className={styles.ghostButton}
                      disabled={busy}
                      onClick={() => decide(report, 'Unfounded')}
                    >
                      Improcedente
                    </button>
                    <button
                      type="button"
                      className={styles.ghostButton}
                      disabled={busy}
                      onClick={() => decide(report, 'Appropriate')}
                    >
                      Procedente, manter anúncio
                    </button>
                    {ad && (
                      <button
                        type="button"
                        className={styles.dangerButton}
                        disabled={busy}
                        onClick={() => {
                          setActionError('')
                          setReason('')
                          setPendingTakedown(report)
                        }}
                      >
                        Procedente e reprovar anúncio
                      </button>
                    )}
                  </div>
                )}
              </li>
            )
          })}
        </ul>
      )}

      <Pager list={list} />

      {pendingTakedown && (
        <ConfirmDialog
          title="Reprovar o anúncio?"
          text={`“${pendingTakedown.advertisement.title}” sai do ar e a denúncia fica como procedente. O anunciante ainda pode ver o anúncio em "Meus anúncios".`}
          confirmLabel="Reprovar anúncio"
          isBusy={busyId === pendingTakedown.id}
          error={actionError}
          onCancel={() => setPendingTakedown(null)}
          onConfirm={() => decide(pendingTakedown, 'Appropriate', 'Rejected', reason)}
        >
          <ReasonField value={reason} onChange={setReason} />
        </ConfirmDialog>
      )}
    </div>
  )
}
