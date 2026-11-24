import { useCallback, useState } from 'react'
import { Link } from 'react-router-dom'
import { fetchAuditLog } from '../../services/adminService'
import { AUDIT_ACTIONS, adStatusLabel } from '../../utils/adminLabels'
import { ListStatus, Pager } from './ListState'
import useAdminList from './useAdminList'
import styles from './Admin.module.css'

function formatDateTime(value) {
  if (!value) return '—'

  const date = new Date(value)
  return Number.isNaN(date.getTime())
    ? '—'
    : date.toLocaleString('pt-BR', { dateStyle: 'short', timeStyle: 'short' })
}

/** O que mudou, em uma linha: "Ativo → Reprovado", "Suspensa por 7 dias". */
function detailText(entry) {
  const details = entry.details ?? {}

  if (entry.action === 'advertisement_status' && details.to) {
    return `${adStatusLabel(details.from)} → ${adStatusLabel(details.to)}`
  }

  if (entry.action === 'user_suspended') {
    return details.days ? `Por ${details.days} dias` : 'Sem prazo'
  }

  if (entry.action === 'report_decided' && details.advertisement_status) {
    return `Anúncio: ${adStatusLabel(details.advertisement_status)}`
  }

  return ''
}

/**
 * Histórico da moderação (RNF020): quem fez o quê, quando e por quê. Só
 * leitura — o registro é gravado pela API a cada ação de um administrador.
 */
export default function AuditLog({ token }) {
  const [action, setAction] = useState('')

  const load = useCallback((page) => fetchAuditLog({ action, page }, token), [action, token])
  const list = useAdminList(load, 'Não foi possível carregar o histórico.')

  return (
    <div>
      <div className={styles.toolbar}>
        <label className={styles.field}>
          <span className={styles.fieldLabel}>Ação</span>
          <select className={styles.select} value={action} onChange={(event) => setAction(event.target.value)}>
            <option value="">Todas</option>
            {AUDIT_ACTIONS.map((option) => (
              <option key={option.value} value={option.value}>
                {option.label}
              </option>
            ))}
          </select>
        </label>
        {list.status === 'ready' && <span className={styles.count}>{list.total} registros</span>}
      </div>

      <ListStatus list={list} emptyMessage="Nenhuma ação registrada ainda." />

      {list.status === 'ready' && list.items.length > 0 && (
        <div className={styles.tableWrap}>
          <table className={styles.table}>
            <thead>
              <tr>
                <th>Quando</th>
                <th>Quem</th>
                <th>Ação</th>
                <th>Sobre</th>
                <th>Motivo</th>
              </tr>
            </thead>
            <tbody>
              {list.items.map((entry) => {
                const detail = detailText(entry)
                const target = entry.target_label ?? (entry.target_id ? `#${entry.target_id}` : '—')

                return (
                  <tr key={entry.id}>
                    <td>{formatDateTime(entry.created_at)}</td>
                    <td>{entry.admin ?? '—'}</td>
                    <td>
                      {entry.action_label}
                      {detail && <span className={styles.muted}>{detail}</span>}
                    </td>
                    <td>
                      {entry.target_type === 'advertisement' && entry.action !== 'advertisement_deleted' ? (
                        <Link to={`/anuncio/${entry.target_id}`}>{target}</Link>
                      ) : (
                        target
                      )}
                    </td>
                    <td>{entry.reason || <span className={styles.muted}>—</span>}</td>
                  </tr>
                )
              })}
            </tbody>
          </table>
        </div>
      )}

      <Pager list={list} />
    </div>
  )
}
