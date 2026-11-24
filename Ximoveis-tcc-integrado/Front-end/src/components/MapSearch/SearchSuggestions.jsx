import { MapPinIcon, SearchIcon, SparkleIcon } from '../icons/Icons'
import styles from './SearchSuggestions.module.css'

/**
 * Pesquisas prontas, montadas pelo algoritmo de interesse (searchProfile.js):
 * as mesmas no bloco da tela inicial (etapa 1) e no bloco do mapa (etapa 2).
 *
 * `layout="row"` (celular): uma linha que rola para o lado, sem tampar o mapa.
 * Embaixo, os controles do que alimenta o algoritmo: usar a localização e
 * limpar o histórico guardado neste navegador.
 */
export default function SearchSuggestions({
  suggestions = [],
  onSuggestion,
  personal = false,
  hasHistory = false,
  hasOrigin = false,
  locating = false,
  locationError = '',
  onUseLocation,
  onClearHistory,
  layout = 'wrap',
  limit = Infinity,
}) {
  if (suggestions.length === 0) return null

  // no bloco da etapa 1 vão poucas: filtros e IA têm de caber sem rolar
  const shown = suggestions.slice(0, limit)

  return (
    <div className={styles.suggestions}>
      <p className={styles.suggestionsTitle}>{personal ? 'Sugestões para você' : 'Pesquisas sugeridas'}</p>

      <div className={layout === 'row' ? styles.suggestionRow : styles.suggestionWrap}>
        {shown.map((suggestion) => (
          <button
            key={suggestion.id}
            type="button"
            className={`${styles.suggestion} ${suggestion.kind === 'ai' ? styles.suggestionAi : ''}`}
            // sem roubar o foco do campo: a lista some quando o foco sai do bloco
            onMouseDown={(event) => event.preventDefault()}
            onClick={() => onSuggestion?.(suggestion)}
          >
            {suggestion.kind === 'ai' ? (
              <SparkleIcon className={styles.suggestionIcon} aria-hidden="true" />
            ) : (
              <SearchIcon className={styles.suggestionIcon} aria-hidden="true" />
            )}
            {suggestion.label}
          </button>
        ))}
      </div>

      <p className={styles.suggestionsFoot}>
        {!hasOrigin && (
          <button
            type="button"
            className={styles.linkButton}
            onMouseDown={(event) => event.preventDefault()}
            onClick={onUseLocation}
            disabled={locating}
          >
            <MapPinIcon className={styles.suggestionIcon} aria-hidden="true" />
            {locating ? 'Localizando...' : 'Usar minha localização'}
          </button>
        )}
        {(hasHistory || hasOrigin) && (
          <button
            type="button"
            className={styles.linkButton}
            onMouseDown={(event) => event.preventDefault()}
            onClick={onClearHistory}
          >
            Limpar histórico
          </button>
        )}
      </p>

      {locationError && (
        <p className={styles.error} role="alert">
          {locationError}
        </p>
      )}
    </div>
  )
}
