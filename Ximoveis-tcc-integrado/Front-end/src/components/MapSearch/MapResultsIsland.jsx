import { useEffect, useRef, useState } from 'react'
import { AreaIcon, ArrowRightIcon, BathIcon, BedIcon, ImageIcon, MapPinIcon } from '../icons/Icons'
import { unsupportedText } from '../../utils/proximityLabel'
import styles from './MapResultsIsland.module.css'

const BUSINESS_LABELS = { venda: 'Venda', aluguel: 'Aluguel', temporada: 'Temporada' }

/**
 * A "ilha" da direita no computador: os imóveis da busca (ou os recomendados),
 * numa lista que rola. Cada card conversa com o seu pino: passar o mouse
 * acende o pino, clicar leva o mapa até ele, e um toque no pino traz o card
 * para a vista (`scrollToId`).
 *
 * `intro` (etapa 1, antes de pesquisar): os recomendados em cards grandes,
 * com foto em destaque. Clicar num deles, ou no título, abre a etapa 2 (a
 * lista inteira com os pinos) — `onExpand`.
 */

/** Quantos recomendados a etapa 1 mostra. */
const INTRO_COUNT = 6
export default function MapResultsIsland({
  title,
  subtitle,
  status,
  error,
  cards,
  notes,
  unsupported,
  unlocatedCount,
  hasMore,
  loadingMore,
  highlightedId,
  scrollToId,
  needsLogin,
  onLogin,
  onMore,
  onHover,
  onFocus,
  onOpen,
  intro = false,
  onExpand,
  areaActive = false,
  onClearArea,
  pinnedId = null,
}) {
  const listRef = useRef(null)
  const cardRefs = useRef(new Map())

  useEffect(() => {
    if (scrollToId == null) return

    cardRefs.current.get(scrollToId)?.scrollIntoView({ behavior: 'smooth', block: 'nearest' })
  }, [scrollToId])

  // nova busca: a lista volta para o topo
  useEffect(() => {
    listRef.current?.scrollTo({ top: 0 })
  }, [title, subtitle])

  // etapa 1: casa clicada no mapa sobe para o topo; a lista rola até ela
  useEffect(() => {
    if (intro && pinnedId != null) listRef.current?.scrollTo({ top: 0, behavior: 'smooth' })
  }, [intro, pinnedId])

  if (intro) {
    // a casa clicada no mapa vem primeiro, destacada, mesmo fora das primeiras
    const pinned = pinnedId == null ? null : cards.find((card) => card.id === pinnedId)
    const introCards = pinned ? [pinned, ...cards.filter((card) => card.id !== pinnedId)] : cards

    return (
      <aside className={`${styles.island} ${styles.islandIntro}`} aria-label="Imóveis recomendados">
        <button type="button" className={`${styles.header} ${styles.headerButton}`} onClick={onExpand}>
          <span className={styles.title}>{title}</span>
          {subtitle && <span className={styles.subtitle}>{subtitle}</span>}
        </button>

        <div className={styles.list} ref={listRef}>
          {status === 'loading' && <Skeleton count={3} />}
          {status === 'error' && (
            <p className={`${styles.message} ${styles.messageError}`} role="alert">
              {error}
            </p>
          )}
          {status === 'ready' &&
            introCards.slice(0, INTRO_COUNT).map((card) => (
              <IntroCard
                key={card.id}
                card={card}
                active={card.id === highlightedId}
                onHover={onHover}
                onFocus={onFocus}
                onOpen={onOpen}
              />
            ))}
          {status === 'ready' && cards.length > 0 && (
            <button type="button" className={styles.more} onClick={onExpand}>
              Ver todos os recomendados
            </button>
          )}
        </div>
      </aside>
    )
  }

  return (
    <aside className={styles.island} aria-label="Imóveis encontrados">
      <header className={styles.header}>
        <h2 className={styles.title}>{title}</h2>
        {subtitle && <p className={styles.subtitle}>{subtitle}</p>}
        {areaActive && (
          <button type="button" className={styles.clearArea} onClick={onClearArea}>
            Ver todas as regiões
          </button>
        )}
      </header>

      <div className={styles.list} ref={listRef}>
        {needsLogin && (
          <div className={styles.message}>
            <p>A busca com IA é para quem tem conta.</p>
            <button type="button" className={styles.action} onClick={onLogin}>
              Entrar para pesquisar com IA
            </button>
          </div>
        )}

        {status === 'loading' && !needsLogin && <Skeleton />}

        {status === 'error' && (
          <p className={`${styles.message} ${styles.messageError}`} role="alert">
            {error}
          </p>
        )}

        {status === 'ready' && (
          <>
            {unsupported.map((criterion, index) => (
              <p key={`u${index}`} className={styles.note} role="status">
                {unsupportedText(criterion)}
              </p>
            ))}
            {notes.map((note, index) => (
              <p key={`n${index}`} className={styles.note} role="status">
                {note}
              </p>
            ))}

            {cards.length === 0 && (
              <p className={styles.message}>Nenhum imóvel encontrado. Tente outra região ou menos filtros.</p>
            )}

            {cards.map((card) => (
              <ResultCard
                key={card.id}
                card={card}
                active={card.id === highlightedId}
                cardRef={(element) => {
                  if (element) cardRefs.current.set(card.id, element)
                  else cardRefs.current.delete(card.id)
                }}
                onHover={onHover}
                onFocus={onFocus}
                onOpen={onOpen}
              />
            ))}

            {unlocatedCount > 0 && (
              <p className={styles.note}>
                {unlocatedCount === 1
                  ? '1 imóvel da lista não tem localização no mapa.'
                  : `${unlocatedCount} imóveis da lista não têm localização no mapa.`}
              </p>
            )}

            {hasMore && (
              <button type="button" className={styles.more} onClick={onMore} disabled={loadingMore}>
                {loadingMore ? 'Carregando...' : 'Ver mais imóveis'}
              </button>
            )}
          </>
        )}
      </div>
    </aside>
  )
}

function ResultCard({ card, active, cardRef, onHover, onFocus, onOpen }) {
  const [failedSrc, setFailedSrc] = useState(null)
  const label = BUSINESS_LABELS[card.type]

  return (
    <article
      ref={cardRef}
      className={`${styles.card} ${active ? styles.cardActive : ''}`}
      onMouseEnter={() => onHover(card.id)}
      onMouseLeave={() => onHover(null)}
    >
      <button type="button" className={styles.cardMain} onClick={() => onFocus(card.id)} aria-label={`Ver ${card.title} no mapa`}>
        <span className={styles.photo}>
          {card.image && card.image !== failedSrc ? (
            <img src={card.image} alt="" loading="lazy" onError={() => setFailedSrc(card.image)} />
          ) : (
            <ImageIcon className={styles.photoIcon} aria-hidden="true" />
          )}
          {label && <span className={styles.badge}>{label}</span>}
        </span>

        <span className={styles.info}>
          <span className={styles.price}>{card.price}</span>
          <span className={styles.cardTitle}>{card.title}</span>
          <span className={styles.meta}>
            {card.bedrooms ? (
              <span>
                <BedIcon className={styles.metaIcon} aria-hidden="true" />
                {card.bedrooms}
              </span>
            ) : null}
            {card.bathrooms ? (
              <span>
                <BathIcon className={styles.metaIcon} aria-hidden="true" />
                {card.bathrooms}
              </span>
            ) : null}
            {card.area ? (
              <span>
                <AreaIcon className={styles.metaIcon} aria-hidden="true" />
                {card.area} m²
              </span>
            ) : null}
          </span>
          {card.location && (
            <span className={styles.place}>
              <MapPinIcon className={styles.metaIcon} aria-hidden="true" />
              {card.location}
            </span>
          )}
        </span>
      </button>

      <button type="button" className={styles.details} onClick={() => onOpen(card.id)}>
        Ver detalhes
        <ArrowRightIcon className={styles.detailsIcon} aria-hidden="true" />
      </button>
    </article>
  )
}

/** Card grande da etapa 1: foto em cima, preço e dados embaixo. */
function IntroCard({ card, active, onHover, onFocus, onOpen }) {
  const [failedSrc, setFailedSrc] = useState(null)
  const label = BUSINESS_LABELS[card.type]

  return (
    <article
      className={`${styles.introCard} ${active ? styles.cardActive : ''}`}
      onMouseEnter={() => onHover(card.id)}
      onMouseLeave={() => onHover(null)}
    >
      <button type="button" className={styles.introMain} onClick={() => onFocus(card.id)} aria-label={`Ver ${card.title} no mapa`}>
        <span className={styles.introPhoto}>
          {card.image && card.image !== failedSrc ? (
            <img src={card.image} alt="" loading="lazy" onError={() => setFailedSrc(card.image)} />
          ) : (
            <ImageIcon className={styles.photoIcon} aria-hidden="true" />
          )}
          {label && <span className={styles.badge}>{label}</span>}
        </span>
        <span className={styles.introInfo}>
          <span className={styles.price}>{card.price}</span>
          <span className={styles.cardTitle}>{card.title}</span>
          <span className={styles.meta}>
            {card.bedrooms ? (
              <span>
                <BedIcon className={styles.metaIcon} aria-hidden="true" />
                {card.bedrooms}
              </span>
            ) : null}
            {card.bathrooms ? (
              <span>
                <BathIcon className={styles.metaIcon} aria-hidden="true" />
                {card.bathrooms}
              </span>
            ) : null}
            {card.area ? (
              <span>
                <AreaIcon className={styles.metaIcon} aria-hidden="true" />
                {card.area} m²
              </span>
            ) : null}
          </span>
          {card.location && (
            <span className={styles.place}>
              <MapPinIcon className={styles.metaIcon} aria-hidden="true" />
              {card.location}
            </span>
          )}
        </span>
      </button>
      <button type="button" className={styles.details} onClick={() => onOpen(card.id)}>
        Ver detalhes
        <ArrowRightIcon className={styles.detailsIcon} aria-hidden="true" />
      </button>
    </article>
  )
}

function Skeleton({ count = 4 }) {
  return (
    <div className={styles.skeleton} role="status" aria-label="Carregando imóveis">
      {Array.from({ length: count }, (_, index) => index).map((index) => (
        <span key={index} className={styles.skeletonCard} />
      ))}
    </div>
  )
}
