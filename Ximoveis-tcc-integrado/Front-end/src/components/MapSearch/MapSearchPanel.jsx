import { useEffect, useRef, useState } from 'react'
import { SearchIcon, SparkleIcon } from '../icons/Icons'
import SearchSuggestions from './SearchSuggestions'
import { SEARCH_TABS } from '../../data/mock'
import { PROPERTY_TYPES } from '../../utils/adForm'
import { ROOM_OPTIONS, priceRangesFor } from '../../utils/adFilters'
import { AI_MIN_LENGTH } from '../../utils/mapSearch'
import styles from './MapSearchPanel.module.css'

/** Pedidos de exemplo da busca com IA, que funcionam com os anúncios da carga. */
const AI_EXAMPLES = [
  'Casa com piscina em Valinhos',
  'Apartamento para alugar em Campinas até R$ 3.000',
  'Casa à venda em Vinhedo com 3 quartos',
]

/**
 * A busca do mapa: as duas pesquisas da tela inicial (a normal, com filtros, e
 * a com IA) num formato compacto.
 *
 * - computador (`layout="desktop"`): um bloco só, no canto esquerdo. É o mesmo
 *   bloco da tela inicial, que desliza até aqui (view transition "search-block").
 * - celular (`layout="mobile"`): a barra de busca no topo e as opções embaixo,
 *   em cima do teclado. No modo IA as opções viram exemplos de pedido.
 */
export default function MapSearchPanel({
  layout,
  search,
  onSearch,
  onAiSearch,
  keyboardInset = 0,
  autoFocus = '',
  sheetHidden = false,
  suggestionProps = {},
  alwaysSuggest = false,
}) {
  const [tab, setTab] = useState(search.tab)
  const [filters, setFilters] = useState(search.filters)
  const [mode, setMode] = useState(autoFocus === 'ai' ? 'ai' : search.mode)
  const [aiText, setAiText] = useState(search.ai)
  const [aiError, setAiError] = useState('')
  const [sheetOpen, setSheetOpen] = useState(true)
  // depois de pesquisar, as sugestões voltam quando a pessoa clica no campo de novo
  const [suggestOpen, setSuggestOpen] = useState(false)
  const inputRef = useRef(null)
  const aiInputRef = useRef(null)

  // Vindo do toque no campo da tela inicial (celular), o teclado já abre aqui.
  useEffect(() => {
    if (autoFocus === 'ai') (aiInputRef.current ?? inputRef.current)?.focus()
    else if (autoFocus) inputRef.current?.focus()
  }, [autoFocus])

  const kind = tab === 'alugar' ? 'rent' : 'sale'

  // Aba e filtros valem na hora, como os filtros do Google Maps; o texto só
  // vai quando a pessoa manda buscar.
  function apply(next) {
    setFilters(next)
    onSearch({ tab, filters: next })
  }

  function changeTab(id) {
    // venda e aluguel têm escalas de preço diferentes: a faixa da aba anterior não serve
    const next = { ...filters, price: '' }

    setTab(id)
    setFilters(next)
    onSearch({ tab: id, filters: next })
  }

  function submitNormal(event) {
    event?.preventDefault()
    // apertar Buscar é pesquisar, mesmo sem texto: abre a tela de resultados
    onSearch({ tab, filters, submitted: true })
  }

  function submitAi(event, text = aiText) {
    event?.preventDefault()

    const prompt = text.trim()

    if (prompt.length < AI_MIN_LENGTH) {
      setAiError('Descreva o imóvel com pelo menos 3 letras.')
      return
    }

    setAiError('')
    onAiSearch(prompt)
  }

  const tabs = (
    <div className={styles.tabs} role="tablist" aria-label="Tipo de negociação">
      {SEARCH_TABS.map((item) => (
        <button
          key={item.id}
          type="button"
          role="tab"
          aria-selected={item.id === tab}
          className={`${styles.tab} ${item.id === tab ? styles.tabActive : ''}`}
          onClick={() => changeTab(item.id)}
        >
          {item.label}
        </button>
      ))}
    </div>
  )

  const chips = (
    <div className={styles.chips}>
      <label className={styles.chip}>
        <span className="visually-hidden">Tipo de imóvel</span>
        <select value={filters.property_type} onChange={(event) => apply({ ...filters, property_type: event.target.value })}>
          <option value="">Tipo</option>
          {PROPERTY_TYPES.map(({ value, label }) => (
            <option key={value} value={value}>
              {label}
            </option>
          ))}
        </select>
      </label>
      <label className={styles.chip}>
        <span className="visually-hidden">Quartos</span>
        <select value={filters.rooms} onChange={(event) => apply({ ...filters, rooms: event.target.value })}>
          <option value="">Quartos</option>
          {ROOM_OPTIONS.map(({ value, label }) => (
            <option key={value} value={value}>
              {label}
            </option>
          ))}
        </select>
      </label>
      <label className={styles.chip}>
        <span className="visually-hidden">Faixa de preço</span>
        <select value={filters.price} onChange={(event) => apply({ ...filters, price: event.target.value })}>
          <option value="">Preço</option>
          {priceRangesFor(kind).map(({ value, label }) => (
            <option key={value} value={value}>
              {label}
            </option>
          ))}
        </select>
      </label>
    </div>
  )

  const suggestionList = (
    <SearchSuggestions {...suggestionProps} layout={layout === 'desktop' ? 'wrap' : 'row'} />
  )

  if (layout === 'desktop') {
    return (
      <aside
        className={styles.panel}
        aria-label="Busca de imóveis"
        onBlur={(event) => {
          if (!event.currentTarget.contains(event.relatedTarget)) setSuggestOpen(false)
        }}
      >
        {tabs}

        <div className={styles.body}>
          <form className={styles.row} onSubmit={submitNormal} role="search">
            <label className={styles.field}>
              <SearchIcon className={styles.fieldIcon} />
              <span className="visually-hidden">Cidade, bairro ou endereço</span>
              <input
                ref={inputRef}
                type="search"
                value={filters.q}
                placeholder="Cidade, bairro ou endereço"
                onFocus={() => setSuggestOpen(true)}
                onChange={(event) => setFilters({ ...filters, q: event.target.value })}
              />
            </label>
            <button type="submit" className={styles.button}>
              Buscar
            </button>
          </form>

          {chips}

          {(alwaysSuggest || suggestOpen) && suggestionList}

          <form className={styles.aiBox} onSubmit={submitAi}>
            <p className={styles.aiTitle}>
              <SparkleIcon className={styles.aiIcon} />
              Busca inteligente com IA
            </p>
            <div className={styles.row}>
              <label className={styles.field}>
                <span className="visually-hidden">Descreva o imóvel que você procura</span>
                <input
                  ref={aiInputRef}
                  type="text"
                  value={aiText}
                  maxLength={2000}
                  placeholder="Ex.: casa com piscina em Valinhos"
                  onChange={(event) => {
                    setAiText(event.target.value)
                    setAiError('')
                  }}
                />
              </label>
              <button type="submit" className={styles.buttonGhost}>
                Buscar
              </button>
            </div>
            {aiError && (
              <p className={styles.error} role="alert">
                {aiError}
              </p>
            )}
          </form>
        </div>
      </aside>
    )
  }

  const isAi = mode === 'ai'

  return (
    <>
      <div className={styles.topBar}>
        <form className={styles.row} onSubmit={isAi ? submitAi : submitNormal} role="search">
          <button
            type="button"
            className={`${styles.modeButton} ${isAi ? styles.modeButtonOn : ''}`}
            aria-pressed={isAi}
            aria-label={isAi ? 'Voltar para a busca normal' : 'Usar a busca com IA'}
            onClick={() => {
              setMode(isAi ? 'normal' : 'ai')
              setAiError('')
              setSheetOpen(true)
            }}
          >
            <SparkleIcon className={styles.modeIcon} />
          </button>
          <label className={styles.field}>
            {!isAi && <SearchIcon className={styles.fieldIcon} />}
            <span className="visually-hidden">{isAi ? 'Descreva o imóvel que você procura' : 'Cidade, bairro ou endereço'}</span>
            <input
              ref={isAi ? aiInputRef : inputRef}
              type={isAi ? 'text' : 'search'}
              value={isAi ? aiText : filters.q}
              placeholder={isAi ? 'Descreva o imóvel com IA' : 'Cidade, bairro ou endereço'}
              onFocus={() => setSheetOpen(true)}
              onChange={(event) => {
                if (isAi) {
                  setAiText(event.target.value)
                  setAiError('')
                } else {
                  setFilters({ ...filters, q: event.target.value })
                }
              }}
            />
          </label>
          <button type="submit" className={styles.button}>
            Buscar
          </button>
        </form>
        {aiError && (
          <p className={styles.error} role="alert">
            {aiError}
          </p>
        )}
      </div>

      {!sheetHidden && (
      <div
        className={`${styles.sheet} ${sheetOpen ? '' : styles.sheetClosed}`}
        style={{ transform: keyboardInset ? `translateY(-${keyboardInset}px)` : undefined }}
      >
        <button
          type="button"
          className={styles.handle}
          aria-label={sheetOpen ? 'Esconder as opções da pesquisa' : 'Mostrar as opções da pesquisa'}
          aria-expanded={sheetOpen}
          onClick={() => setSheetOpen((open) => !open)}
        >
          <span className={styles.handleBar} />
        </button>

        {sheetOpen &&
          (isAi ? (
            <div className={styles.examples}>
              <p className={styles.sheetLabel}>Experimente pedir</p>
              {AI_EXAMPLES.map((example) => (
                <button
                  key={example}
                  type="button"
                  className={styles.example}
                  onClick={() => {
                    setAiText(example)
                    submitAi(null, example)
                  }}
                >
                  <SparkleIcon className={styles.aiIcon} />
                  {example}
                </button>
              ))}
            </div>
          ) : (
            <>
              {tabs}
              {chips}
              {suggestionList}
            </>
          ))}
      </div>
      )}
    </>
  )
}
