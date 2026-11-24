import { useEffect, useState } from 'react'
import { fetchOverview } from '../../services/adminService'
import { ApiError } from '../../services/api'
import { ADMIN_AD_STATUSES } from '../../utils/adminLabels'
import styles from './Admin.module.css'

/** Números de entrada do painel; cada destaque leva à aba onde se age sobre ele. */
export default function AdminOverview({ token, onOpenTab }) {
  const [overview, setOverview] = useState(null)
  const [error, setError] = useState('')

  useEffect(() => {
    let active = true

    fetchOverview(token)
      .then((response) => {
        if (active) setOverview(response)
      })
      .catch((caught) => {
        if (active) {
          setError(caught instanceof ApiError ? caught.message : 'Não foi possível carregar o resumo.')
        }
      })

    return () => {
      active = false
    }
  }, [token])

  if (error) {
    return (
      <p className={`${styles.state} ${styles.stateError}`} role="alert">
        {error}
      </p>
    )
  }

  if (!overview) return <p className={styles.state}>Carregando...</p>

  const totalAds = Object.values(overview.advertisements ?? {}).reduce((sum, count) => sum + count, 0)

  return (
    <div className={styles.overview}>
      <div className={styles.statGrid}>
        <button
          type="button"
          className={`${styles.stat} ${overview.open_reports > 0 ? styles.statAlert : ''}`}
          onClick={() => onOpenTab('denuncias')}
        >
          <span className={styles.statValue}>{overview.open_reports}</span>
          <span className={styles.statLabel}>Denúncias abertas</span>
        </button>
        <button type="button" className={styles.stat} onClick={() => onOpenTab('anuncios')}>
          <span className={styles.statValue}>{totalAds}</span>
          <span className={styles.statLabel}>Anúncios</span>
        </button>
        <button type="button" className={styles.stat} onClick={() => onOpenTab('usuarios')}>
          <span className={styles.statValue}>{overview.users}</span>
          <span className={styles.statLabel}>Usuários</span>
        </button>
        <button type="button" className={styles.stat} onClick={() => onOpenTab('usuarios')}>
          <span className={styles.statValue}>{overview.admins}</span>
          <span className={styles.statLabel}>Administradores</span>
        </button>
        <button
          type="button"
          className={`${styles.stat} ${overview.suspended > 0 ? styles.statAlert : ''}`}
          onClick={() => onOpenTab('usuarios')}
        >
          <span className={styles.statValue}>{overview.suspended ?? 0}</span>
          <span className={styles.statLabel}>Contas suspensas</span>
        </button>
      </div>

      <h2 className={styles.sectionTitle}>Anúncios por situação</h2>
      <ul className={styles.breakdown}>
        {ADMIN_AD_STATUSES.map(({ value, label }) => (
          <li key={value} className={styles.breakdownItem}>
            <span>{label}</span>
            <strong>{overview.advertisements?.[value] ?? 0}</strong>
          </li>
        ))}
      </ul>
    </div>
  )
}
