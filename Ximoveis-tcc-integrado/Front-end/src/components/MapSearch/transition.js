import { flushSync } from 'react-dom'

/** Classe no <html> enquanto a transição acontece: desliga as animações de entrada próprias. */
export const TRANSITION_CLASS = 'vt-search'

/**
 * Navega com a "view transition" do navegador: o bloco de busca da tela
 * inicial desliza e encolhe até o lugar do bloco do mapa (os dois têm
 * `view-transition-name: search-block`). Sem suporte, ou com o sistema pedindo
 * menos movimento, só navega; o bloco do mapa tem a própria animação de entrada.
 */
/**
 * Troca o estado da própria tela com a mesma animação (a tela inicial virando
 * a etapa 1 do mapa, sem mudar de página).
 */
export function updateWithTransition(update) {
  const reduce = window.matchMedia?.('(prefers-reduced-motion: reduce)').matches

  if (!document.startViewTransition || reduce) {
    update()
    return
  }

  const root = document.documentElement

  root.classList.add(TRANSITION_CLASS)
  document.startViewTransition(() => flushSync(update)).finished.finally(() => root.classList.remove(TRANSITION_CLASS))
}

export function navigateWithTransition(navigate, url) {
  const reduce = window.matchMedia?.('(prefers-reduced-motion: reduce)').matches

  if (!document.startViewTransition || reduce) {
    navigate(url)
    return
  }

  const root = document.documentElement

  root.classList.add(TRANSITION_CLASS)

  const transition = document.startViewTransition(() => {
    flushSync(() => navigate(url))
  })

  transition.finished.finally(() => root.classList.remove(TRANSITION_CLASS))
}
