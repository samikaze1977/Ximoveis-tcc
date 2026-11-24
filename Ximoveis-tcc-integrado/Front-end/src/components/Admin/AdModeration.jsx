import { useCallback, useState } from 'react'
import { Link } from 'react-router-dom'
import { fetchAdminAdvertisements, updateAdvertisementStatus } from '../../services/adminService'
import { deleteAdvertisement } from '../../services/advertisementService'
import { ApiError } from '../../services/api'
import { ADMIN_AD_STATUSES, adStatusLabel, plural } from '../../utils/adminLabels'
import ConfirmDialog from './ConfirmDialog'
import { ListStatus, Pager, formatDate } from './ListState'
import useAdminList from './useAdminList'
import styles from './Admin.module.css'

/** Mudanças que tiram o anúncio da vitrine: pedem confirmação. */
const TAKEDOWN_STATUSES = ['Rejected', 'Paused', 'Closed']

/**
 * Todos os anúncios, em qualquer situação — a vitrine só mostra os publicados.
 * A busca vai ao enviar o formulário, não a cada tecla: cada letra seria uma
 * consulta ao banco.
 */
export default function AdModeration({ token }) {
  const [statusFilter, setStatusFilter] = useState('')
  const [typeFilter, setTypeFilter] = useState('')
  const [reportedOnly, setReportedOnly] = useState(false)
  const [searchInput, setSearchInput] = useState('')
  const [search, setSearch] = useState('')
  const [busyId, setBusyId] = useState(null)
  const [actionError, setActionError] = useState('')
  const [pendingChange, setPendingChange] = useState(null) // { ad, status }
  const [pendingDelete, setPendingDelete] = useState(null) // ad
  // motivo opcional da moderação, que o dono do anúncio recebe no sino
  const [reason, setReason] = useState('')

  const load = useCallback(
    (page) => fetchAdminAdvertisements({ status: statusFilter, type: typeFilter, reported: reportedOnly, search, page }, token),
    [statusFilter, typeFilter, reportedOnly, search, token],
  )
  const list = useAdminList(load, 'Não foi possível carregar os anúncios.')

  async function applyStatus(ad, status) {
    setBusyId(ad.id)
    setActionError('')

    try {
      await updateAdvertisementStatus(ad.id, status, token, pendingChange ? reason : '')
      setPendingChange(null)
      setReason('')
      list.reload()
    } catch (caught) {
      setActionError(caught instanceof ApiError ? caught.message : 'Não foi possível alterar a situação.')
    } finally {
      setBusyId(null)
    }
  }

  async function confirmDelete() {
    const ad = pendingDelete

    setBusyId(ad.id)
    setActionError('')

    try {
      await deleteAdvertisement(ad.id, token, reason)
      setPendingDelete(null)
      setReason('')
      list.reload()
    } catch (caught) {
      setActionError(caught instanceof ApiError ? caught.message : 'Não foi possível excluir o anúncio.')
    } finally {
      setBusyId(null)
    }
  }

  function requestStatus(ad, status) {
    if (status === ad.status) return

    setActionError('')

    if (TAKEDOWN_STATUSES.includes(status) && ad.status === 'Active') {
      setReason('')
      setPendingChange({ ad, status })
    } else {
      applyStatus(ad, status)
    }
  }

  return (
    <div>
      <form
        className={styles.toolbar}
        onSubmit={(event) => {
          event.preventDefault()
          setSearch(searchInput.trim())
        }}
      >
        <label className={styles.field}>
          <span className={styles.fieldLabel}>Situação</span>
          <select
            className={styles.select}
            value={statusFilter}
            onChange={(event) => setStatusFilter(event.target.value)}
          >
            <option value="">Todas</option>
            {ADMIN_AD_STATUSES.map(({ value, label }) => (
              <option key={value} value={value}>
                {label}
              </option>
            ))}
          </select>
        </label>
        <label className={styles.field}>
          <span className={styles.fieldLabel}>Tipo</span>
          <select className={styles.select} value={typeFilter} onChange={(event) => setTypeFilter(event.target.value)}>
            <option value="">Todos</option>
            <option value="Property">Imóveis</option>
            <option value="Service">Serviços</option>
          </select>
        </label>
        <label className={`${styles.field} ${styles.fieldGrow}`}>
          <span className={styles.fieldLabel}>Buscar</span>
          <input
            className={styles.input}
            type="search"
            value={searchInput}
            maxLength={100}
            placeholder="Título, cidade, bairro, CEP, anunciante, e-mail ou nº do anúncio"
            onChange={(event) => setSearchInput(event.target.value)}
          />
        </label>
        <label className={styles.checkField}>
          <input type="checkbox" checked={reportedOnly} onChange={(event) => setReportedOnly(event.target.checked)} />
          Só com denúncias
        </label>
        <button type="submit" className={styles.primaryButton}>
          Buscar
        </button>
      </form>

      {actionError && !pendingChange && !pendingDelete && (
        <p className={`${styles.state} ${styles.stateError}`} role="alert">
          {actionError}
        </p>
      )}

      <ListStatus list={list} emptyMessage="Nenhum anúncio encontrado." />

      {list.status === 'ready' && list.items.length > 0 && (
        <div className={styles.tableWrap}>
          <table className={styles.table}>
            <thead>
              <tr>
                <th>Anúncio</th>
                <th>Anunciante</th>
                <th>Denúncias abertas</th>
                <th>Criado em</th>
                <th>Situação</th>
                <th>
                  <span className="visually-hidden">Ações</span>
                </th>
              </tr>
            </thead>
            <tbody>
              {list.items.map((ad) => (
                <tr key={ad.id}>
                  <td>
                    <Link to={`/anuncio/${ad.id}`}>{ad.title}</Link>
                    <span className={styles.muted}>
                      #{ad.id} · {ad.type === 'Property' ? 'Imóvel' : 'Serviço'}
                      {ad.location ? ` · ${ad.location}` : ''}
                    </span>
                  </td>
                  <td>
                    {ad.owner?.name ?? '—'}
                    {ad.owner?.email && <span className={styles.muted}>{ad.owner.email}</span>}
                  </td>
                  <td>
                    {ad.open_reports_count > 0 ? (
                      <span className={`${styles.badge} ${styles.badgeAlert}`}>
                        {plural(ad.open_reports_count, 'denúncia', 'denúncias')}
                      </span>
                    ) : (
                      '—'
                    )}
                  </td>
                  <td>{formatDate(ad.created_at)}</td>
                  <td>
                    <select
                      className={styles.select}
                      value={ad.status}
                      disabled={busyId === ad.id}
                      aria-label={`Situação de ${ad.title}`}
                      onChange={(event) => requestStatus(ad, event.target.value)}
                    >
                      {ADMIN_AD_STATUSES.map(({ value, label }) => (
                        <option key={value} value={value}>
                          {label}
                        </option>
                      ))}
                    </select>
                  </td>
                  <td>
                    <button
                      type="button"
                      className={styles.dangerButton}
                      disabled={busyId === ad.id}
                      onClick={() => {
                        setActionError('')
                        setReason('')
                        setPendingDelete(ad)
                      }}
                    >
                      Excluir
                    </button>
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      )}

      <Pager list={list} />

      {pendingChange && (
        <ConfirmDialog
          title={`Mudar para "${adStatusLabel(pendingChange.status)}"?`}
          text={`“${pendingChange.ad.title}” deixa de aparecer na vitrine.`}
          confirmLabel="Confirmar"
          isBusy={busyId === pendingChange.ad.id}
          error={actionError}
          onCancel={() => setPendingChange(null)}
          onConfirm={() => applyStatus(pendingChange.ad, pendingChange.status)}
        >
          <ReasonField value={reason} onChange={setReason} />
        </ConfirmDialog>
      )}

      {pendingDelete && (
        <ConfirmDialog
          title="Excluir este anúncio?"
          text={`“${pendingDelete.title}” sai do site de vez, com as fotos. Isso não pode ser desfeito. O anunciante recebe um aviso.`}
          confirmLabel="Excluir anúncio"
          busyLabel="Excluindo..."
          isBusy={busyId === pendingDelete.id}
          error={actionError}
          onCancel={() => setPendingDelete(null)}
          onConfirm={confirmDelete}
        >
          <ReasonField value={reason} onChange={setReason} />
        </ConfirmDialog>
      )}
    </div>
  )
}

/** Motivo opcional, enviado ao anunciante junto do aviso no sino. */
function ReasonField({ value, onChange }) {
  return (
    <label className={styles.reasonField}>
      <span className={styles.fieldLabel}>Motivo para o anunciante (opcional)</span>
      <textarea
        className={styles.reasonInput}
        value={value}
        maxLength={300}
        rows={3}
        placeholder="Ex.: as fotos não são deste imóvel."
        onChange={(event) => onChange(event.target.value)}
      />
    </label>
  )
}
