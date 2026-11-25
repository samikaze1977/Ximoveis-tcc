import { useEffect, useRef, useState } from 'react'
import { BuildingIcon } from '../icons/Icons'
import MapPage from '../../pages/MapPage'
import { updateWithTransition } from '../MapSearch/transition'
import { HERO_IMAGE_URL, PROPERTY_COUNT_LABEL } from '../../data/mock'
import SearchCard from '../SearchCard/SearchCard'
import styles from './Hero.module.css'

/**
 * Topo da tela inicial. No computador, o primeiro clique na busca não troca de
 * página: o fundo vira o mapa, o bloco desliza para a esquerda e os
 * recomendados aparecem à direita (etapa 1). Só pesquisar, ou clicar num
 * recomendado, leva para /mapa (etapa 2).
 */
/** Se o mapa demorar demais, revela assim mesmo (com o aviso de carregando). */
const REVEAL_TIMEOUT_MS = 10000

export default function Hero({ onAuthRequired }) {
  // Clicou na busca: o mapa começa a carregar invisível, por trás da tela
  // inicial, que continua igual (dá até para seguir digitando). Quando mapa e
  // casas estão prontos, a troca acontece de uma vez, com a animação.
  const [stage, setStage] = useState(null) // { tab, focus }
  const [revealed, setRevealed] = useState(false)
  const filtersRef = useRef(undefined)
  const revealedRef = useRef(false)

  // uma vez só: o aviso de pronto e o tempo limite podem chegar os dois
  function reveal() {
    if (revealedRef.current) return

    revealedRef.current = true
    updateWithTransition(() => {
      setRevealed(true)
      // a tela inicial podia estar rolada até o bloco de busca: o mapa ocupa a tela do topo
      window.scrollTo(0, 0)
    })
  }

  /** "Esconder mapa": volta para a tela inicial normal, com a mesma animação. */
  function hide() {
    revealedRef.current = false
    updateWithTransition(() => {
      setRevealed(false)
      setStage(null)
      window.scrollTo(0, 0)
    })
    // o navegador tenta manter a seção de baixo no lugar quando o topo muda de
    // altura (ancoragem de rolagem): depois de desenhar, volta ao topo de novo
    window.requestAnimationFrame(() => window.scrollTo({ top: 0, behavior: 'instant' }))
  }

  // Depois da troca a página mostra o mapa, do topo (e não o que estava embaixo).
  useEffect(() => {
    if (revealed) window.scrollTo({ top: 0, behavior: 'instant' })
  }, [revealed])

  useEffect(() => {
    if (!stage || revealed) return undefined

    const timer = window.setTimeout(reveal, REVEAL_TIMEOUT_MS)

    return () => window.clearTimeout(timer)
  }, [stage, revealed])

  const embedded = stage
    ? {
        tab: stage.tab,
        // o foco só vai para o mapa quando ele aparece: antes, a pessoa está no campo daqui
        focus: revealed ? stage.focus : '',
        filters: filtersRef.current,
        revealed,
        onReady: reveal,
        onHide: hide,
      }
    : null

  return (
    <>
      {!revealed && renderHero()}
      {stage && (
        <div className={revealed ? undefined : styles.preloading} {...(revealed ? {} : { inert: '', 'aria-hidden': true })}>
          <MapPage embedded={embedded} onAuthRequired={onAuthRequired} />
        </div>
      )}
    </>
  )

  function renderHero() {
    return (
    <section
      className={styles.hero}
      style={{ '--hero-image': `url(${HERO_IMAGE_URL})` }}
    >
      <div className={`container ${styles.content}`}>
        <span className={styles.badge}>
          <BuildingIcon className={styles.badgeIcon} />
          {PROPERTY_COUNT_LABEL}
        </span>

        <h1 className={styles.title}>
          Encontre o imóvel
          <br />
          <span className={styles.titleHighlight}>ideal para você</span>
        </h1>

        <p className={styles.subtitle}>
          Venda, aluguel e serviços para a casa, com mapa, fotos e busca com IA. Rápido,
          seguro e sem burocracia.
        </p>

        <SearchCard
          onAuthRequired={onAuthRequired}
          onOpenMap={(next) => setStage(next)}
          loadingMap={Boolean(stage) && !revealed}
          onTabChange={(tab) => setStage((current) => (current ? { ...current, tab } : current))}
          onFiltersChange={(filters) => {
            filtersRef.current = filters
          }}
        />
      </div>
    </section>
    )
  }
}
