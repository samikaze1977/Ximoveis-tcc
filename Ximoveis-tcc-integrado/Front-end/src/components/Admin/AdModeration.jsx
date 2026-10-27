import { useCallback, useState } from 'react'
import { Link } from 'react-router-dom'
import { fetchAdminAdvertisements, updateAdvertisementStatus } from '../../services/adminService'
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
  const [searchInput, setSearchInput] = useState('')
  const [search, setSearch] = useState('')
  const [busyId, setBusyId] = useState(null)
  const [actionError, setActionError] = useState('')
  const [pendingChange, setPendingChange] = useState(null) // { ad, status }

  const load = useCallback(
    (page) => fetchAdminAdvertisements({ status: statusFilter, search, page }, token),
    [statusFilter, search, token],
  )
  const list = useAdminList(load, 'Não foi possível carregar os anúncios.')

  async function applyStatus(ad, status) {
    setBusyId(ad.id)
    setActionError('')

    try {
      await updateAdvertisementStatus(ad.id, status, token)
      setPendingChange(null)
      list.reload()
    } catch (caught) {
      setActionError(caught instanceof ApiError ? caught.message : 'Não foi possível alterar a situação.')
    } finally {
      setBusyId(null)
    }
  }

  function requestStatus(ad, status) {
    if (status === ad.status) return

    setActionError('')

    if (TAKEDOWN_STATUSES.includes(status) && ad.status === 'Active') {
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
        <label className={`${styles.field} ${styles.fieldGrow}`}>
          <span className={styles.fieldLabel}>Título</span>
          <input
            className={styles.input}
            type="search"
            value={searchInput}
            maxLength={100}
            placeholder="Buscar pelo título"
            onChange={(event) => setSearchInput(event.target.value)}
          />
        </label>
        <button type="submit" className={styles.primaryButton}>
          Buscar
        </button>
      </form>

      {actionError && !pendingChange && (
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
              </tr>
            </thead>
            <tbody>
              {list.items.map((ad) => (
                <tr key={ad.id}>
                  <td>
                    <Link to={`/anuncio/${ad.id}`}>{ad.title}</Link>
                    <span className={styles.muted}>
                      {ad.type === 'Property' ? 'Imóvel' : 'Serviço'}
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
        />
      )}
    </div>
  )
}
