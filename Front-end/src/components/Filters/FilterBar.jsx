import { useEffect, useId, useState } from 'react'
import { SearchIcon } from '../icons/Icons'
import { PROPERTY_TYPES, SERVICE_CATEGORIES } from '../../utils/adForm'
import { EMPTY_FILTERS, ROOM_OPTIONS, hasActiveFilters, priceRangesFor } from '../../utils/adFilters'
import styles from './FilterBar.module.css'

/**
 * Barra de filtros das vitrines Comprar, Alugar e Serviços.
 *
 * O texto é aplicado ao enviar o formulário; os seletores, no próprio clique.
 * A diferença é proposital: esperar o "Buscar" para aplicar um seletor esconde
 * o efeito da escolha, e aplicar o texto a cada tecla dispararia uma requisição
 * por letra digitada.
 */
export default function FilterBar({ kind, filters, onChange, resultCount }) {
  const id = useId()
  const [term, setTerm] = useState(filters.q)

  // A URL pode mudar sem passar por aqui — pelo botão de voltar do navegador,
  // ou por uma busca feita na tela inicial. A caixa acompanha.
  useEffect(() => {
    setTerm(filters.q)
  }, [filters.q])

  const forService = kind === 'service'
  const priceRanges = priceRangesFor(kind)

  function apply(patch) {
    onChange({ ...filters, ...patch })
  }

  function handleSubmit(event) {
    event.preventDefault()
    apply({ q: term })
  }

  return (
    <form className={styles.bar} onSubmit={handleSubmit} role="search">
      <div className={styles.searchRow}>
        <label className={styles.searchField} htmlFor={`${id}-q`}>
          <SearchIcon className={styles.searchIcon} />
          <span className="visually-hidden">
            {forService ? 'Buscar serviço por nome ou cidade' : 'Buscar por cidade, bairro ou endereço'}
          </span>
          <input
            id={`${id}-q`}
            type="search"
            className={styles.searchInput}
            placeholder={
              forService ? 'Serviço, categoria ou cidade...' : 'Cidade, bairro ou endereço...'
            }
            value={term}
            onChange={(event) => setTerm(event.target.value)}
          />
        </label>

        <button type="submit" className={styles.searchButton}>
          Buscar
        </button>
      </div>

      <div className={styles.controls}>
        {forService ? (
          <label className={styles.control}>
            <span className="visually-hidden">Categoria</span>
            <select
              className={styles.select}
              value={filters.category}
              onChange={(event) => apply({ category: event.target.value })}
            >
              <option value="">Categoria</option>
              {SERVICE_CATEGORIES.map((category) => (
                <option key={category} value={category}>
                  {category}
                </option>
              ))}
            </select>
          </label>
        ) : (
          <>
            <label className={styles.control}>
              <span className="visually-hidden">Tipo de imóvel</span>
              <select
                className={styles.select}
                value={filters.property_type}
                onChange={(event) => apply({ property_type: event.target.value })}
              >
                <option value="">Tipo de imóvel</option>
                {PROPERTY_TYPES.map(({ value, label }) => (
                  <option key={value} value={value}>
                    {label}
                  </option>
                ))}
              </select>
            </label>

            <label className={styles.control}>
              <span className="visually-hidden">Quartos</span>
              <select
                className={styles.select}
                value={filters.rooms}
                onChange={(event) => apply({ rooms: event.target.value })}
              >
                <option value="">Quartos</option>
                {ROOM_OPTIONS.map(({ value, label }) => (
                  <option key={value} value={value}>
                    {label}
                  </option>
                ))}
              </select>
            </label>
          </>
        )}

        <label className={styles.control}>
          <span className="visually-hidden">Faixa de preço</span>
          <select
            className={styles.select}
            value={filters.price}
            onChange={(event) => apply({ price: event.target.value })}
          >
            <option value="">Faixa de preço</option>
            {priceRanges.map(({ value, label }) => (
              <option key={value} value={value}>
                {label}
              </option>
            ))}
          </select>
        </label>

        {hasActiveFilters(filters) && (
          <button
            type="button"
            className={styles.clearButton}
            // O termo é limpo à mão: a caixa é controlada por `term`, e só o
            // efeito de sincronia acima a devolveria ao vazio, um render depois.
            onClick={() => {
              setTerm('')
              onChange(EMPTY_FILTERS)
            }}
          >
            Limpar filtros
          </button>
        )}
      </div>

      {/* A contagem é a resposta ao filtro; sem ela, filtrar para zero parece
          um erro de carregamento. */}
      {resultCount != null && (
        <p className={styles.count} role="status">
          {resultCount} {resultCount === 1 ? 'anúncio encontrado' : 'anúncios encontrados'}
        </p>
      )}
    </form>
  )
}
