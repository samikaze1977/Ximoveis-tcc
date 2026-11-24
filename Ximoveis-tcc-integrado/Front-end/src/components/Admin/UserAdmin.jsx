import { useCallback, useState } from 'react'
import { fetchAdminUsers, grantAdmin, revokeAdmin } from '../../services/adminService'
import { ApiError } from '../../services/api'
import ConfirmDialog from './ConfirmDialog'
import UserProfileDialog from './UserProfileDialog'
import { ListStatus, Pager, formatDate } from './ListState'
import { plural } from '../../utils/adminLabels'
import useAdminList from './useAdminList'
import styles from './Admin.module.css'

/**
 * Contas e acesso de administrador. Conceder vale a partir do próximo login da
 * pessoa; revogar encerra na hora as sessões de admin dela. A própria conta
 * não tem o botão de revogar — a API também recusa.
 */
export default function UserAdmin({ token, currentUserId }) {
  const [searchInput, setSearchInput] = useState('')
  const [search, setSearch] = useState('')
  const [busyId, setBusyId] = useState(null)
  const [feedback, setFeedback] = useState({ kind: '', text: '' })
  const [pendingRevoke, setPendingRevoke] = useState(null)
  const [profileId, setProfileId] = useState(null)

  const load = useCallback((page) => fetchAdminUsers({ search, page }, token), [search, token])
  const list = useAdminList(load, 'Não foi possível carregar os usuários.')

  async function run(user, action) {
    setBusyId(user.id)
    setFeedback({ kind: '', text: '' })

    try {
      const response = await action(user.id, token)
      setFeedback({ kind: 'ok', text: response?.message ?? 'Pronto.' })
      setPendingRevoke(null)
      list.reload()
    } catch (caught) {
      setFeedback({
        kind: 'error',
        text: caught instanceof ApiError ? caught.message : 'Não foi possível alterar o acesso.',
      })
    } finally {
      setBusyId(null)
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
        <label className={`${styles.field} ${styles.fieldGrow}`}>
          <span className={styles.fieldLabel}>Nome ou e-mail</span>
          <input
            className={styles.input}
            type="search"
            value={searchInput}
            maxLength={100}
            placeholder="Buscar usuário"
            onChange={(event) => setSearchInput(event.target.value)}
          />
        </label>
        <button type="submit" className={styles.primaryButton}>
          Buscar
        </button>
      </form>

      {feedback.text && !pendingRevoke && (
        <p
          className={`${styles.state} ${feedback.kind === 'error' ? styles.stateError : styles.stateOk}`}
          role={feedback.kind === 'error' ? 'alert' : 'status'}
        >
          {feedback.text}
        </p>
      )}

      <ListStatus list={list} emptyMessage="Nenhum usuário encontrado." />

      {list.status === 'ready' && list.items.length > 0 && (
        <div className={styles.tableWrap}>
          <table className={styles.table}>
            <thead>
              <tr>
                <th>Usuário</th>
                <th>Anúncios</th>
                <th>Desde</th>
                <th>Acesso</th>
                <th>Moderação</th>
              </tr>
            </thead>
            <tbody>
              {list.items.map((user) => (
                <tr key={user.id}>
                  <td>
                    {user.name}
                    <span className={styles.muted}>{user.email}</span>
                    <div className={styles.userBadges}>
                      {user.suspended && <span className={`${styles.badge} ${styles.badgeAlert}`}>Suspensa</span>}
                      {user.warnings_count > 0 && (
                        <span className={styles.badge}>{plural(user.warnings_count, 'advertência', 'advertências')}</span>
                      )}
                      {user.deletion_scheduled_for && (
                        <span className={`${styles.badge} ${styles.badgeAlert}`}>Exclusão agendada</span>
                      )}
                    </div>
                  </td>
                  <td>{user.advertisements_count}</td>
                  <td>{formatDate(user.created_at)}</td>
                  <td>
                    <div className={styles.accessCell}>
                      {user.is_admin && <span className={styles.badge}>Administrador</span>}
                      {!user.is_admin && (
                        <button
                          type="button"
                          className={styles.ghostButton}
                          disabled={busyId === user.id}
                          onClick={() => run(user, grantAdmin)}
                        >
                          Tornar admin
                        </button>
                      )}
                      {user.is_admin && user.id !== currentUserId && (
                        <button
                          type="button"
                          className={styles.dangerButton}
                          disabled={busyId === user.id}
                          onClick={() => {
                            setFeedback({ kind: '', text: '' })
                            setPendingRevoke(user)
                          }}
                        >
                          Remover admin
                        </button>
                      )}
                    </div>
                  </td>
                  <td>
                    <button type="button" className={styles.ghostButton} onClick={() => setProfileId(user.id)}>
                      Ver ficha
                    </button>
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      )}

      <Pager list={list} />

      {profileId && (
        <UserProfileDialog
          userId={profileId}
          token={token}
          currentUserId={currentUserId}
          onClose={() => setProfileId(null)}
          onChanged={list.reload}
        />
      )}

      {pendingRevoke && (
        <ConfirmDialog
          title="Remover acesso de administrador?"
          text={`${pendingRevoke.name} perde o acesso ao painel imediatamente e precisará entrar de novo como usuário comum.`}
          confirmLabel="Remover acesso"
          isBusy={busyId === pendingRevoke.id}
          error={feedback.kind === 'error' ? feedback.text : ''}
          onCancel={() => setPendingRevoke(null)}
          onConfirm={() => run(pendingRevoke, revokeAdmin)}
        />
      )}
    </div>
  )
}
