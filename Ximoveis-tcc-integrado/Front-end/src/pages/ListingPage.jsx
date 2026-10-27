import { useCallback, useEffect, useMemo, useRef, useState } from 'react'
import { useNavigate, useSearchParams } from 'react-router-dom'
import PropertyCard from '../components/PropertyCard/PropertyCard'
import PageBackdrop from '../components/PageBackdrop/PageBackdrop'
import FilterBar from '../components/Filters/FilterBar'
import { useAuth } from '../context/AuthContext'
import { fetchAdvertisements } from '../services/advertisementService'
import { appendUniqueById, toCardProps } from '../utils/listingFormat'
import {
  filterKindFor,
  filtersFromParams,
  hasActiveFilters,
  paramsFromFilters,
  toApiQuery,
} from '../utils/adFilters'
import { ApiError } from '../services/api'
import styles from './ListingPage.module.css'
import AISearchBox from '../components/AISearchBox/AISearchBox'

/** Tamanho padrão da página da API; usado para reiniciar a cascata a cada lote. */
const PAGE_SIZE = 20

/** O que a paginação da API diz sobre a busca inteira. */
function pageInfo(response) {
  const meta = response?.meta ?? {}

  return {
    total: meta.total ?? response?.data?.length ?? 0,
    page: meta.current_page ?? 1,
    lastPage: meta.last_page ?? 1,
  }
}

/**
 * Vitrine das páginas Comprar, Alugar e Serviços. As três diferem apenas pelo
 * filtro fixo enviado à API e pelos textos, então compartilham este componente.
 *
 * Os filtros escolhidos pelo usuário moram na barra de endereço, não no estado
 * daqui: assim a busca feita na tela inicial chega como uma navegação comum, o
 * botão de voltar do navegador desfaz um filtro, e recarregar não perde nada.
 */
export default function ListingPage({
  title,
  subtitle,
  type,
  businessType,
  emptyMessage,
  onAuthRequired,
}) {
  const [items, setItems] = useState([])
  const [total, setTotal] = useState(0)
  const [page, setPage] = useState(1)
  const [lastPage, setLastPage] = useState(1)
  const [status, setStatus] = useState('loading') // 'loading' | 'ready' | 'error'
  const [error, setError] = useState('')
  const [isLoadingMore, setIsLoadingMore] = useState(false)
  const [loadMoreError, setLoadMoreError] = useState('')
  const [searchParams, setSearchParams] = useSearchParams()
  const { accessToken } = useAuth()
  const navigate = useNavigate()

  const filters = useMemo(() => filtersFromParams(searchParams), [searchParams])
  const kind = filterKindFor({ type, businessType })

  // A consulta precisa ser estável entre renders: como ela é a dependência do
  // efeito de busca, um objeto novo a cada render viraria uma requisição por
  // render. A cadeia se sustenta porque `searchParams` só muda de identidade
  // quando a URL muda de verdade.
  const apiQuery = useMemo(
    () => toApiQuery(filters, { type, businessType }),
    [filters, type, businessType],
  )

  // A busca em vigor. O "carregar mais" confere contra ela antes de juntar a
  // resposta: se os filtros mudaram no meio, a página que chegou é de outra
  // busca e seria misturada à nova.
  const currentQueryRef = useRef(apiQuery)

  useEffect(() => {
    let active = true

    currentQueryRef.current = apiQuery
    setStatus('loading')
    setError('')
    setLoadMoreError('')
    setIsLoadingMore(false)

    fetchAdvertisements(apiQuery, accessToken)
      .then((response) => {
        if (!active) return

        const info = pageInfo(response)

        setItems((response?.data ?? []).map(toCardProps))
        // O total é da busca inteira; `data` traz só a primeira página, e contar
        // por ela diria "20 anúncios" para qualquer resultado maior que isso.
        setTotal(info.total)
        setPage(info.page)
        setLastPage(info.lastPage)
        setStatus('ready')
      })
      .catch((caught) => {
        if (!active) return

        setError(
          caught instanceof ApiError ? caught.message : 'Não foi possível carregar os anúncios.',
        )
        setStatus('error')
      })

    return () => {
      active = false
    }
  }, [apiQuery, accessToken])

  /**
   * A vitrine só mostrava a primeira página: com 30 imóveis à venda, 10 não
   * tinham como ser alcançados. A página seguinte é juntada à lista, sem
   * repetir anúncio.
   */
  async function handleLoadMore() {
    const query = apiQuery

    setIsLoadingMore(true)
    setLoadMoreError('')

    try {
      const response = await fetchAdvertisements({ ...query, page: page + 1 }, accessToken)

      if (currentQueryRef.current !== query) return

      const info = pageInfo(response)

      setItems((current) => appendUniqueById(current, (response?.data ?? []).map(toCardProps)))
      setTotal(info.total)
      setPage(info.page)
      setLastPage(info.lastPage)
    } catch (caught) {
      if (currentQueryRef.current !== query) return

      setLoadMoreError(
        caught instanceof ApiError ? caught.message : 'Não foi possível carregar mais anúncios.',
      )
    } finally {
      if (currentQueryRef.current === query) setIsLoadingMore(false)
    }
  }

  /**
   * Trocar um filtro é navegar. `replace` mantém o histórico utilizável: sem
   * ele, mexer em três seletores exigiria três toques no botão de voltar para
   * sair da página.
   */
  const handleFilterChange = useCallback(
    (next) => setSearchParams(paramsFromFilters(next), { replace: true }),
    [setSearchParams],
  )

  const filtered = hasActiveFilters(filters)
  const remaining = Math.max(total - items.length, 0)

  return (
    <section className={styles.page}>
      <PageBackdrop />

      <div className="container">
        <header className={styles.header}>
          <h1 className={styles.title}>{title}</h1>
          <p className={styles.subtitle}>{subtitle}</p>
        </header>

        <AISearchBox kind={type === 'Service' ? 'service' : 'property'} onAuthRequired={onAuthRequired} />
        <FilterBar
          kind={kind}
          filters={filters}
          onChange={handleFilterChange}
          resultCount={status === 'ready' ? total : null}
        />

        {status === 'loading' && <p className={styles.state}>Carregando anúncios...</p>}

        {status === 'error' && (
          <p className={`${styles.state} ${styles.stateError}`} role="alert">
            {error}
          </p>
        )}

        {/* Vazio por filtro e vazio por falta de anúncio são situações
            diferentes: a primeira se resolve afrouxando a busca, e dizer
            "ainda não há imóveis" ali seria falso. */}
        {status === 'ready' && items.length === 0 && (
          <p className={styles.state}>
            {filtered
              ? 'Nenhum anúncio corresponde a esses filtros. Tente ampliar a busca.'
              : emptyMessage}
          </p>
        )}

        {status === 'ready' && items.length > 0 && (
          <div className={styles.grid}>
            {items.map((item, index) => (
              <div
                className={styles.cardSlot}
                key={item.id}
                // A cascata recomeça a cada lote e tem teto: medida pelo índice
                // absoluto, os cards do segundo lote nasceriam todos no teto,
                // meio segundo depois do clique.
                style={{ '--delay': `${Math.min((index % PAGE_SIZE) * 45, 500)}ms` }}
              >
                <PropertyCard
                  property={item}
                  onViewDetails={(id) => navigate(`/anuncio/${id}`)}
                  onAuthRequired={onAuthRequired}
                />
              </div>
            ))}
          </div>
        )}

        {status === 'ready' && page < lastPage && (
          <div className={styles.more}>
            {loadMoreError && (
              <p className={styles.moreError} role="alert">
                {loadMoreError}
              </p>
            )}

            <button
              type="button"
              className={styles.moreButton}
              onClick={handleLoadMore}
              disabled={isLoadingMore}
            >
              {isLoadingMore
                ? 'Carregando...'
                : `Carregar mais (${remaining} ${remaining === 1 ? 'restante' : 'restantes'})`}
            </button>
          </div>
        )}
      </div>
    </section>
  )
}
