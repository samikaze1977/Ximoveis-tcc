import styles from './Admin.module.css'

/** Carregando, erro, vazio e paginação: o mesmo em todas as abas do painel. */
export function ListStatus({ list, emptyMessage }) {
  if (list.status === 'loading') return <p className={styles.state}>Carregando...</p>

  if (list.status === 'error') {
    return (
      <p className={`${styles.state} ${styles.stateError}`} role="alert">
        {list.error}
      </p>
    )
  }

  if (list.items.length === 0) return <p className={styles.state}>{emptyMessage}</p>

  return null
}

export function Pager({ list }) {
  if (list.status !== 'ready' || list.lastPage <= 1) return null

  return (
    <nav className={styles.pager} aria-label="Paginação">
      <button
        type="button"
        className={styles.ghostButton}
        onClick={() => list.setPage(list.page - 1)}
        disabled={list.page <= 1}
      >
        Anterior
      </button>
      <span className={styles.pagerInfo}>
        Página {list.page} de {list.lastPage}
      </span>
      <button
        type="button"
        className={styles.ghostButton}
        onClick={() => list.setPage(list.page + 1)}
        disabled={list.page >= list.lastPage}
      >
        Próxima
      </button>
    </nav>
  )
}

export function formatDate(value) {
  if (!value) return '—'

  const date = new Date(value)
  return Number.isNaN(date.getTime()) ? '—' : date.toLocaleDateString('pt-BR')
}
