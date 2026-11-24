import { useEffect, useRef, useState } from 'react'
import { useNavigate } from 'react-router-dom'
import { SearchIcon } from '../icons/Icons'
import { SEARCH_TABS } from '../../data/mock'
import { PROPERTY_TYPES } from '../../utils/adForm'
import { EMPTY_FILTERS, ROOM_OPTIONS, paramsFromFilters, priceRangesFor } from '../../utils/adFilters'
import AISearchBox from '../AISearchBox/AISearchBox'
import SearchSuggestions from '../MapSearch/SearchSuggestions'
import { navigateWithTransition } from '../MapSearch/transition'
import { isDesktop, mapUrlFor } from '../../utils/mapSearch'
import styles from './SearchCard.module.css'

/** A aba escolhida decide a vitrine de destino e a escala da faixa de preço. */
const TAB_DESTINATION = { comprar: '/comprar', alugar: '/alugar' }
const TAB_KIND = { comprar: 'sale', alugar: 'rent' }

/**
 * Busca da tela inicial. Ela não lista nada aqui: monta os filtros e leva para
 * a vitrine correspondente, que é quem sabe buscar e paginar.
 *
 * Por isso os filtros viajam na URL — /comprar?q=pinheiros&rooms=3 — e não num
 * estado compartilhado entre as duas telas.
 */
/*
 * `inMap` (etapa 1 do mapa, no computador): o mesmo bloco, no mesmo formato,
 * agora à esquerda com o mapa no fundo. Aqui a pessoa ainda escolhe aba,
 * filtros e sugestões; só ao buscar ele encolhe para o bloco de pesquisa
 * (etapa 2, ?lista=1).
 */
export default function SearchCard({
  onAuthRequired,
  inMap = false,
  initialTab,
  autoFocus = '',
  onTabChange,
  suggestionProps = {},
  onOpenMap,
  initialFilters,
  onFiltersChange,
  loadingMap = false,
}) {
  const [activeTabId, setActiveTabId] = useState(initialTab ?? SEARCH_TABS[0].id)
  const [filters, setFilters] = useState(initialFilters ?? EMPTY_FILTERS)
  const navigate = useNavigate()
  const leavingRef = useRef(false)
  const inputRef = useRef(null)

  // Vindo do clique no campo da tela inicial, o foco continua no campo.
  useEffect(() => {
    // sem rolar a página: quem decide o que aparece é a troca para o mapa
    if (inMap && autoFocus === 'busca') inputRef.current?.focus({ preventScroll: true })
  }, [inMap, autoFocus])

  const activeTab = SEARCH_TABS.find((tab) => tab.id === activeTabId)
  const kind = TAB_KIND[activeTabId]

  function update(patch) {
    const next = { ...filters, ...patch }

    setFilters(next)
    // a tela inicial guarda o que foi digitado enquanto o mapa carrega
    onFiltersChange?.(next)
  }

  function handleTabChange(tabId) {
    // Venda e aluguel têm escalas de preço diferentes; guardar a faixa da aba
    // anterior mandaria "até R$ 300 mil" para a vitrine de aluguel.
    setActiveTabId(tabId)
    update({ price: '' })
    onTabChange?.(tabId)
  }

  function handleSearchSubmit(event) {
    event.preventDefault()

    // Já no mapa (etapa 1): buscar, mesmo sem texto, abre a lista (etapa 2).
    if (inMap) {
      navigateWithTransition(navigate, `${mapUrlFor({ tab: activeTabId, filters })}&lista=1`)
      return
    }

    // No computador a busca abre o mapa: o cartão desliza para a esquerda e
    // os imóveis aparecem na ilha da direita.
    if (isDesktop()) {
      navigateWithTransition(navigate, mapUrlFor({ tab: activeTabId, filters }))
      return
    }

    const search = new URLSearchParams(paramsFromFilters(filters)).toString()

    navigate(`${TAB_DESTINATION[activeTabId]}${search ? `?${search}` : ''}`)
  }

  // No celular basta tocar no campo: o design muda na hora para o mapa, com a
  // busca no topo e as opções embaixo, e o teclado continua lá.
  function handleSearchFocus() {
    if (isDesktop()) return

    navigateWithTransition(navigate, `${mapUrlFor({ tab: activeTabId, filters })}&focus=busca`)
  }

  // No computador, qualquer toque no bloco (campo, aba, filtro ou a caixa da
  // IA) já abre o mapa no modo explorar: o bloco desliza para a esquerda e a
  // pessoa continua de onde clicou (o campo certo já vem com o foco).
  function openMapOnDesktop(event) {
    if (inMap || !isDesktop() || leavingRef.current) return

    const target = event.target
    const tab = target.closest?.('[data-tab]')?.dataset.tab ?? activeTabId
    const focus = target.closest?.('[data-ai-search]') ? 'ai' : 'busca'

    leavingRef.current = true

    // Na tela inicial: o fundo vira mapa ali mesmo (Hero), sem trocar de página.
    if (onOpenMap) {
      onOpenMap({ tab, focus })
      return
    }

    navigateWithTransition(navigate, `${mapUrlFor({ tab, filters })}&focus=${focus}`)
  }

  return (
    <div
      className={`${styles.card} ${inMap ? styles.cardInMap : ''}`}
      onPointerDownCapture={openMapOnDesktop}
      onFocusCapture={openMapOnDesktop}
    >
      <div className={styles.tabs} role="tablist" aria-label="Tipo de negociação">
        {SEARCH_TABS.map((tab) => (
          <button
            key={tab.id}
            type="button"
            role="tab"
            data-tab={tab.id}
            aria-selected={tab.id === activeTabId}
            className={`${styles.tab} ${tab.id === activeTabId ? styles.tabActive : ''}`}
            onClick={() => handleTabChange(tab.id)}
          >
            {tab.label}
          </button>
        ))}
      </div>

      <div className={styles.body}>
        <form className={styles.searchRow} onSubmit={handleSearchSubmit}>
          <label className={styles.searchField}>
            <SearchIcon className={styles.searchIcon} />
            <span className="visually-hidden">Buscar por cidade, bairro ou endereço</span>
            <input
              ref={inputRef}
              type="search"
              className={styles.searchInput}
              placeholder={activeTab.placeholder}
              value={filters.q}
              onFocus={handleSearchFocus}
              onChange={(event) => update({ q: event.target.value })}
            />
          </label>
          <button type="submit" className={styles.searchButton}>
            Buscar
          </button>
        </form>

        {/* As pílulas são <select> de verdade, e não botões com aparência de
            menu: é o select que o teclado e o leitor de tela já sabem operar. */}
        <div className={styles.filters}>
          <label className={styles.filterChip}>
            <span className="visually-hidden">Tipo de imóvel</span>
            <select
              className={styles.filterSelect}
              value={filters.property_type}
              onChange={(event) => update({ property_type: event.target.value })}
            >
              <option value="">Tipo de imóvel</option>
              {PROPERTY_TYPES.map(({ value, label }) => (
                <option key={value} value={value}>
                  {label}
                </option>
              ))}
            </select>
          </label>

          <label className={styles.filterChip}>
            <span className="visually-hidden">Quartos</span>
            <select
              className={styles.filterSelect}
              value={filters.rooms}
              onChange={(event) => update({ rooms: event.target.value })}
            >
              <option value="">Quartos</option>
              {ROOM_OPTIONS.map(({ value, label }) => (
                <option key={value} value={value}>
                  {label}
                </option>
              ))}
            </select>
          </label>

          <label className={styles.filterChip}>
            <span className="visually-hidden">Faixa de preço</span>
            <select
              className={styles.filterSelect}
              value={filters.price}
              onChange={(event) => update({ price: event.target.value })}
            >
              <option value="">Faixa de preço</option>
              {priceRangesFor(kind).map(({ value, label }) => (
                <option key={value} value={value}>
                  {label}
                </option>
              ))}
            </select>
          </label>
        </div>

        {inMap && <SearchSuggestions {...suggestionProps} limit={4} />}

        {/* a tela inicial avisa, discreta, que o mapa está chegando */}
        {loadingMap && (
          <p className={styles.mapLoading} role="status">
            <span className={styles.mapSpinner} aria-hidden="true" />
            Carregando o mapa...
          </p>
        )}

        <div data-ai-search>
          <AISearchBox onAuthRequired={onAuthRequired} toMap autoFocus={inMap && autoFocus === 'ai'} />
        </div>
      </div>
    </div>
  )
}
