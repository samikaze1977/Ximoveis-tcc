import { useCallback, useEffect, useState } from 'react'
import { Link, useNavigate } from 'react-router-dom'
import PropertyCard from '../components/PropertyCard/PropertyCard'
import DeleteConfirmDialog from '../components/PropertyDetails/DeleteConfirmDialog'
import { TrashIcon } from '../components/icons/Icons'
import { useAuth } from '../context/AuthContext'
import { deleteAdvertisement, fetchMyAdvertisements } from '../services/advertisementService'
import { deleteDraft, fetchDrafts } from '../services/adDraftService'
import { ApiError } from '../services/api'
import { toCardProps } from '../utils/listingFormat'
import { AD_STATUSES, draftDaysLeft } from '../utils/adForm'
import styles from './MyAdsPage.module.css'

const STATUS_MODIFIERS = { Active: styles.statusActive, Paused: styles.statusPaused }

const DRAFT_TYPE_LABELS = { sale: 'Imóvel à venda', rent: 'Imóvel para alugar', service: 'Serviço' }

function daysLeftLabel(expiresAt) {
  const days = draftDaysLeft(expiresAt)

  if (days === null) return 'vale por 7 dias'
  if (days <= 1) return 'vence hoje ou amanhã'

  return `vence em ${days} dias`
}

function statusLabel(status) {
  return AD_STATUSES.find((item) => item.value === status)?.label ?? status
}

/**
 * "Meus anúncios": tudo que a conta publicou, inclusive o que está pausado ou
 * encerrado e por isso não aparece na vitrine. Cada anúncio é o mesmo card da
 * vitrine — o dono vê o que o visitante vê — com a situação e as ações de
 * editar e excluir embaixo.
 */
export default function MyAdsPage({ onAuthRequired }) {
  const { isAuthenticated, accessToken } = useAuth()
  const [items, setItems] = useState([])
  const [drafts, setDrafts] = useState([])
  const [status, setStatus] = useState('loading') // 'loading' | 'ready' | 'error'
  const [error, setError] = useState('')
  // O anúncio que aguarda confirmação de exclusão; nulo com o diálogo fechado.
  const [pendingDelete, setPendingDelete] = useState(null)
  const [isDeleting, setIsDeleting] = useState(false)
  const [deleteError, setDeleteError] = useState('')
  const navigate = useNavigate()

  useEffect(() => {
    if (!isAuthenticated) onAuthRequired?.()
  }, [isAuthenticated, onAuthRequired])

  const load = useCallback(() => {
    if (!accessToken) return undefined

    let active = true

    setStatus('loading')

    fetchMyAdvertisements(accessToken)
      .then((response) => {
        if (!active) return

        setItems(response?.data ?? [])
        setStatus('ready')
      })
      .catch((caught) => {
        if (!active) return

        setError(
          caught instanceof ApiError ? caught.message : 'Não foi possível carregar seus anúncios.',
        )
        setStatus('error')
      })

    return () => {
      active = false
    }
  }, [accessToken])

  useEffect(() => load(), [load])

  // Rascunhos são um complemento da lista: se falharem, os anúncios seguem aparecendo.
  useEffect(() => {
    if (!accessToken) return undefined

    let active = true

    fetchDrafts(accessToken)
      .then((response) => {
        if (active) setDrafts(response?.data ?? [])
      })
      .catch(() => {})

    return () => {
      active = false
    }
  }, [accessToken])

  async function removeDraft(draft) {
    if (!window.confirm(`Apagar o rascunho "${draft.title || 'sem título'}"? Isso não pode ser desfeito.`)) return

    try {
      await deleteDraft(draft.id, accessToken)
      setDrafts((current) => current.filter((item) => item.id !== draft.id))
    } catch {
      setError('Não foi possível apagar o rascunho. Tente novamente.')
      setStatus('error')
    }
  }

  function askToDelete(advertisement) {
    setDeleteError('')
    setPendingDelete(advertisement)
  }

  // Fechar no meio da exclusão esconderia o resultado: o anúncio sumiria (ou
  // não) da lista sem o usuário saber o que aconteceu.
  function cancelDelete() {
    if (!isDeleting) setPendingDelete(null)
  }

  /**
   * A exclusão só some com o card depois que a API confirma; apagar da lista
   * antes deixaria um anúncio que continua no ar parecendo excluído, caso a
   * requisição falhe.
   */
  async function confirmDelete() {
    const target = pendingDelete

    setIsDeleting(true)
    setDeleteError('')

    try {
      await deleteAdvertisement(target.id, accessToken)
      setItems((current) => current.filter((item) => item.id !== target.id))
      setPendingDelete(null)
    } catch (caught) {
      setDeleteError(
        caught instanceof ApiError
          ? caught.message
          : 'Não foi possível excluir o anúncio. Tente novamente.',
      )
    } finally {
      setIsDeleting(false)
    }
  }

  if (!isAuthenticated) {
    return (
      <section className={styles.page}>
        <div className="container">
          <p className={styles.state}>Entre na sua conta para ver seus anúncios.</p>
        </div>
      </section>
    )
  }

  return (
    <section className={styles.page}>
      <div className="container">
        <header className={styles.header}>
          <div>
            <h1 className={styles.title}>Meus anúncios</h1>
            <p className={styles.subtitle}>
              {status === 'ready'
                ? `${items.length} ${items.length === 1 ? 'anúncio publicado' : 'anúncios publicados'}`
                : 'Tudo que você publicou'}
            </p>
          </div>

          <Link className={styles.newButton} to="/anunciar">
            Criar anúncio
          </Link>
        </header>

        {drafts.length > 0 && (
          <section className={styles.drafts} aria-label="Rascunhos">
            <h2 className={styles.draftsTitle}>Rascunhos ({drafts.length})</h2>
            <ul className={styles.draftList}>
              {drafts.map((draft) => (
                <li className={styles.draftItem} key={draft.id}>
                  {/* a primeira foto do rascunho é a capa; sem foto, um marcador */}
                  <div className={styles.draftCover}>
                    {draft.cover ? (
                      <img src={draft.cover} alt="" loading="lazy" />
                    ) : (
                      <span className={styles.draftNoCover}>Sem foto</span>
                    )}
                    {draft.images_count > 1 && <span className={styles.draftCount}>{draft.images_count} fotos</span>}
                  </div>
                  <div className={styles.draftInfo}>
                    <span className={styles.draftName}>{draft.title || 'Sem título'}</span>
                    <span className={styles.draftMeta}>
                      {DRAFT_TYPE_LABELS[draft.ad_type] ?? 'Anúncio'} · salvo em{' '}
                      {new Date(draft.updated_at).toLocaleDateString('pt-BR')} · {daysLeftLabel(draft.expires_at)}
                    </span>
                  </div>
                  <div className={styles.draftActions}>
                    <Link className={styles.editButton} to={`/anunciar?rascunho=${draft.id}`}>
                      Continuar
                    </Link>
                    <button type="button" className={styles.deleteButton} onClick={() => removeDraft(draft)}>
                      Apagar
                    </button>
                  </div>
                </li>
              ))}
            </ul>
          </section>
        )}

        {status === 'loading' && <p className={styles.state}>Carregando seus anúncios...</p>}

        {status === 'error' && (
          <p className={`${styles.state} ${styles.stateError}`} role="alert">
            {error}
          </p>
        )}

        {status === 'ready' && items.length === 0 && (
          <div className={styles.empty}>
            <p className={styles.emptyText}>Você ainda não tem anúncios.</p>
            <Link className={styles.newButton} to="/anunciar">
              Criar o primeiro anúncio
            </Link>
          </div>
        )}

        {status === 'ready' && items.length > 0 && (
          <div className={styles.grid}>
            {items.map((advertisement) => (
              <article className={styles.item} key={advertisement.id}>
                <PropertyCard
                  property={toCardProps(cardSource(advertisement))}
                  onViewDetails={(id) => navigate(`/anuncio/${id}`)}
                  onAuthRequired={onAuthRequired}
                />

                <div className={styles.itemFooter}>
                  <Link className={styles.editButton} to={`/anuncios/${advertisement.id}/editar`}>
                    Editar
                  </Link>
                  <button
                    type="button"
                    className={styles.deleteButton}
                    onClick={() => askToDelete(advertisement)}
                    aria-label={`Excluir o anúncio ${advertisement.title}`}
                  >
                    <TrashIcon className={styles.deleteIcon} />
                    Excluir
                  </button>
                  <span
                    className={`${styles.status} ${STATUS_MODIFIERS[advertisement.status] ?? ''}`}
                  >
                    {statusLabel(advertisement.status)}
                  </span>
                </div>
              </article>
            ))}
          </div>
        )}
      </div>

      {pendingDelete && (
        <DeleteConfirmDialog
          title={pendingDelete.title}
          isDeleting={isDeleting}
          error={deleteError}
          onCancel={cancelDelete}
          onConfirm={confirmDelete}
        />
      )}
    </section>
  )
}

/**
 * Duas diferenças entre a forma do dono e a que o card consome: aqui vem a
 * lista inteira de fotos em vez de uma capa, e os quartos vêm com o nome da
 * coluna (`rooms`), não com o do card.
 */
function cardSource(advertisement) {
  return {
    ...advertisement,
    image: advertisement.medias?.[0]?.url ?? null,
    bedrooms: advertisement.rooms,
  }
}
