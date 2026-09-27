import { useState } from 'react'
import { useNavigate } from 'react-router-dom'
import { SearchIcon } from '../icons/Icons'
import { SEARCH_TABS } from '../../data/mock'
import { PROPERTY_TYPES } from '../../utils/adForm'
import { EMPTY_FILTERS, ROOM_OPTIONS, paramsFromFilters, priceRangesFor } from '../../utils/adFilters'
import AISearchBox from '../AISearchBox/AISearchBox'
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
export default function SearchCard({ onAuthRequired }) {
  const [activeTabId, setActiveTabId] = useState(SEARCH_TABS[0].id)
  const [filters, setFilters] = useState(EMPTY_FILTERS)
  const navigate = useNavigate()

  const activeTab = SEARCH_TABS.find((tab) => tab.id === activeTabId)
  const kind = TAB_KIND[activeTabId]

  function update(patch) {
    setFilters((current) => ({ ...current, ...patch }))
  }

  function handleTabChange(tabId) {
    // Venda e aluguel têm escalas de preço diferentes; guardar a faixa da aba
    // anterior mandaria "até R$ 300 mil" para a vitrine de aluguel.
    setActiveTabId(tabId)
    update({ price: '' })
  }

  function handleSearchSubmit(event) {
    event.preventDefault()

    const search = new URLSearchParams(paramsFromFilters(filters)).toString()

    navigate(`${TAB_DESTINATION[activeTabId]}${search ? `?${search}` : ''}`)
  }

  return (
    <div className={styles.card}>
      <div className={styles.tabs} role="tablist" aria-label="Tipo de negociação">
        {SEARCH_TABS.map((tab) => (
          <button
            key={tab.id}
            type="button"
            role="tab"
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
              type="search"
              className={styles.searchInput}
              placeholder={activeTab.placeholder}
              value={filters.q}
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

        <AISearchBox onAuthRequired={onAuthRequired} />
      </div>
    </div>
  )
}
