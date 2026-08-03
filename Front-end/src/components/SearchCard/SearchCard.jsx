import { useState } from 'react'
import { SearchIcon, ChevronDownIcon } from '../icons/Icons'
import { SEARCH_TABS, QUICK_FILTERS } from '../../data/mock'
import AISearchBox from '../AISearchBox/AISearchBox'
import styles from './SearchCard.module.css'

export default function SearchCard() {
  const [activeTabId, setActiveTabId] = useState(SEARCH_TABS[0].id)
  const [query, setQuery] = useState('')

  const activeTab = SEARCH_TABS.find((tab) => tab.id === activeTabId)

  function handleSearchSubmit(event) {
    event.preventDefault()
    // TODO: integrar com API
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
            onClick={() => setActiveTabId(tab.id)}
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
              type="text"
              className={styles.searchInput}
              placeholder={activeTab.placeholder}
              value={query}
              onChange={(event) => setQuery(event.target.value)}
            />
          </label>
          <button type="submit" className={styles.searchButton}>
            Buscar
          </button>
        </form>

        <div className={styles.filters}>
          {QUICK_FILTERS.map((filter) => (
            <button
              key={filter}
              type="button"
              className={styles.filterChip}
              aria-haspopup="listbox"
              // TODO: integrar com API (abrir opções reais do filtro)
            >
              {filter}
              <ChevronDownIcon className={styles.chevron} />
            </button>
          ))}
        </div>

        <AISearchBox />
      </div>
    </div>
  )
}
