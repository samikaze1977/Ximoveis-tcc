import { useCallback, useEffect, useState } from 'react'
import { Link } from 'react-router-dom'
import { AreaIcon, BedIcon, CloseIcon, ImageIcon, MapPinIcon } from '../icons/Icons'
import { toCardProps } from '../../utils/listingFormat'
import { PROPERTY_TYPES } from '../../utils/adForm'
import styles from './MapPreview.module.css'

/**
 * Prévia do que foi clicado no mapa: um card (um pin) ou a lista dos
 * anúncios que estão no mesmo ponto. Os dados vêm do cache de resumos, que só
 * vai à API na primeira vez que um anúncio é aberto.
 *
 * No computador o card flutua sobre o mapa; no celular fica fixo embaixo.
 */

const BUSINESS_LABELS = { venda: 'Venda', aluguel: 'Aluguel', temporada: 'Temporada' }
const PROPERTY_LABELS = Object.fromEntries(PROPERTY_TYPES.map(({ value, label }) => [value, label]))

export default function MapPreview({ points, getSummaries, onClose }) {
  const [state, setState] = useState({ status: 'loading', summaries: [] })

  const load = useCallback(() => {
    let active = true

    setState({ status: 'loading', summaries: [] })

    getSummaries(points.map((point) => point.id))
      .then((summaries) => {
        if (active) setState({ status: 'ready', summaries })
      })
      .catch(() => {
        if (active) setState({ status: 'error', summaries: [] })
      })

    return () => {
      active = false
    }
  }, [points, getSummaries])

  useEffect(load, [load])

  // Esc fecha a prévia, como o X.
  useEffect(() => {
    function handleKeyDown(event) {
      if (event.key === 'Escape') onClose()
    }

    document.addEventListener('keydown', handleKeyDown)

    return () => document.removeEventListener('keydown', handleKeyDown)
  }, [onClose])

  const isList = points.length > 1
  const approximateIds = new Set(points.filter((point) => point.approximate).map((point) => point.id))

  return (
    <aside className={styles.preview} aria-label={isList ? 'Anúncios neste ponto' : 'Prévia do anúncio'}>
      <header className={styles.header}>
        <p className={styles.heading}>{isList ? `${points.length} anúncios neste ponto` : 'Imóvel selecionado'}</p>
        <button type="button" className={styles.close} aria-label="Fechar prévia" onClick={onClose}>
          <CloseIcon className={styles.closeIcon} />
        </button>
      </header>

      <div className={styles.body}>
        {state.status === 'loading' && <Skeleton count={Math.min(points.length, 3)} />}

        {state.status === 'error' && (
          <div className={styles.message} role="alert">
            <p>Não foi possível carregar este anúncio.</p>
            <button type="button" className={styles.retry} onClick={load}>
              Tentar de novo
            </button>
          </div>
        )}

        {state.status === 'ready' && state.summaries.length === 0 && (
          <p className={styles.message}>Este anúncio não está mais disponível.</p>
        )}

        {state.status === 'ready' &&
          state.summaries.map((summary) => (
            <SummaryCard
              key={summary.id}
              summary={summary}
              approximate={approximateIds.has(summary.id)}
              compact={isList}
            />
          ))}
      </div>
    </aside>
  )
}

function SummaryCard({ summary, approximate, compact }) {
  const [failedSrc, setFailedSrc] = useState(null)
  const card = toCardProps(summary)
  const kind = [BUSINESS_LABELS[card.type], PROPERTY_LABELS[summary.property_type]].filter(Boolean).join(' · ')
  const place = [summary.neighborhood, summary.location].filter(Boolean).join(' — ')

  return (
    <article className={`${styles.card} ${compact ? styles.cardCompact : ''}`}>
      <div className={styles.photo}>
        {card.image && card.image !== failedSrc ? (
          <img src={card.image} alt="" loading="lazy" onError={() => setFailedSrc(card.image)} />
        ) : (
          <ImageIcon className={styles.photoIcon} aria-hidden="true" />
        )}
      </div>

      <div className={styles.info}>
        {kind && <p className={styles.kind}>{kind}</p>}
        <h3 className={styles.title}>{card.title}</h3>
        <p className={styles.price}>{card.price}</p>

        {place && (
          <p className={styles.place}>
            <MapPinIcon className={styles.metaIcon} aria-hidden="true" />
            {place}
          </p>
        )}

        <p className={styles.meta}>
          {card.bedrooms !== null && card.bedrooms !== undefined && (
            <span>
              <BedIcon className={styles.metaIcon} aria-hidden="true" />
              {card.bedrooms} {card.bedrooms === 1 ? 'quarto' : 'quartos'}
            </span>
          )}
          {card.area && (
            <span>
              <AreaIcon className={styles.metaIcon} aria-hidden="true" />
              {card.area} m²
            </span>
          )}
        </p>

        {approximate && <p className={styles.approximate}>Localização aproximada</p>}

        <Link className={styles.button} to={`/anuncio/${summary.id}`}>
          Visualizar anúncio
        </Link>
      </div>
    </article>
  )
}

function Skeleton({ count }) {
  return (
    <div role="status" aria-label="Carregando anúncio">
      {Array.from({ length: count }, (_, index) => (
        <div key={index} className={styles.skeletonCard}>
          <div className={`${styles.skeletonBlock} ${styles.skeletonPhoto}`} />
          <div className={styles.skeletonLines}>
            <div className={styles.skeletonBlock} />
            <div className={styles.skeletonBlock} />
            <div className={`${styles.skeletonBlock} ${styles.skeletonShort}`} />
          </div>
        </div>
      ))}
    </div>
  )
}
