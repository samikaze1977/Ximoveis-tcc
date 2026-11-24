import { useEffect } from 'react'
import { useSearchParams } from 'react-router-dom'
import AdminOverview from '../components/Admin/AdminOverview'
import AdModeration from '../components/Admin/AdModeration'
import AuditLog from '../components/Admin/AuditLog'
import ReportQueue from '../components/Admin/ReportQueue'
import UserAdmin from '../components/Admin/UserAdmin'
import { useAuth } from '../context/AuthContext'
import styles from '../components/Admin/Admin.module.css'

const TABS = [
  { key: 'resumo', label: 'Resumo' },
  { key: 'denuncias', label: 'Denúncias' },
  { key: 'anuncios', label: 'Anúncios' },
  { key: 'usuarios', label: 'Usuários' },
  { key: 'historico', label: 'Histórico' },
]

/**
 * Painel administrativo. A aba vai na URL (?aba=denuncias) para sobreviver ao
 * recarregar e poder ser compartilhada entre quem modera.
 *
 * Esconder a página de quem não é admin é só conveniência: quem protege os
 * dados é a API, que recusa com 403 qualquer token que não seja de admin.
 */
export default function AdminPage({ onAuthRequired }) {
  const { isAuthenticated, isAdmin, accessToken, user } = useAuth()
  const [searchParams, setSearchParams] = useSearchParams()
  const requested = searchParams.get('aba')
  const activeTab = TABS.some((tab) => tab.key === requested) ? requested : 'resumo'

  useEffect(() => {
    if (!isAuthenticated) onAuthRequired?.()
  }, [isAuthenticated, onAuthRequired])

  function openTab(key) {
    setSearchParams(key === 'resumo' ? {} : { aba: key })
  }

  if (!isAuthenticated || !isAdmin) {
    return (
      <section className={styles.page}>
        <div className="container">
          <p className={styles.state}>
            {isAuthenticated
              ? 'Esta área é restrita à equipe de administração.'
              : 'Entre com uma conta de administrador para acessar o painel.'}
          </p>
        </div>
      </section>
    )
  }

  return (
    <section className={styles.page}>
      <div className="container">
        <header className={styles.header}>
          <h1 className={styles.title}>Administração</h1>
          <p className={styles.subtitle}>Moderação de denúncias, anúncios, contas e o histórico das ações</p>
        </header>

        <div className={styles.tabs} role="tablist" aria-label="Seções do painel">
          {TABS.map(({ key, label }) => (
            <button
              key={key}
              type="button"
              role="tab"
              id={`admin-tab-${key}`}
              aria-selected={activeTab === key}
              aria-controls="admin-panel"
              className={`${styles.tab} ${activeTab === key ? styles.tabActive : ''}`}
              onClick={() => openTab(key)}
            >
              {label}
            </button>
          ))}
        </div>

        <div id="admin-panel" role="tabpanel" aria-labelledby={`admin-tab-${activeTab}`}>
          {activeTab === 'resumo' && <AdminOverview token={accessToken} onOpenTab={openTab} />}
          {activeTab === 'denuncias' && <ReportQueue token={accessToken} />}
          {activeTab === 'anuncios' && <AdModeration token={accessToken} />}
          {activeTab === 'usuarios' && <UserAdmin token={accessToken} currentUserId={user?.id} />}
          {activeTab === 'historico' && <AuditLog token={accessToken} />}
        </div>
      </div>
    </section>
  )
}
