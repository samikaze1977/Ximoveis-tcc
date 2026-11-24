import { useEffect, useState } from 'react'
import { DESKTOP_QUERY } from '../../utils/mapSearch'

/** true no computador (a partir de 1024 px); acompanha o redimensionamento. */
export function useDesktop() {
  const [desktop, setDesktop] = useState(() => window.matchMedia(DESKTOP_QUERY).matches)

  useEffect(() => {
    const query = window.matchMedia(DESKTOP_QUERY)
    const update = () => setDesktop(query.matches)

    update()
    query.addEventListener('change', update)

    return () => query.removeEventListener('change', update)
  }, [])

  return desktop
}

/**
 * Quanto o teclado do celular cobre da tela, em px. Quando o navegador não
 * encolhe a página para abrir o teclado, o painel de baixo usa esse valor para
 * ficar em cima dele, e não escondido atrás.
 */
export function useKeyboardInset() {
  const [inset, setInset] = useState(0)

  useEffect(() => {
    const viewport = window.visualViewport

    if (!viewport) return undefined

    const update = () => {
      setInset(Math.max(0, Math.round(window.innerHeight - viewport.height - viewport.offsetTop)))
    }

    update()
    viewport.addEventListener('resize', update)
    viewport.addEventListener('scroll', update)

    return () => {
      viewport.removeEventListener('resize', update)
      viewport.removeEventListener('scroll', update)
    }
  }, [])

  return inset
}
