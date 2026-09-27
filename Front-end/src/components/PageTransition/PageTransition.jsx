import { useEffect } from 'react'
import { useLocation } from 'react-router-dom'
import styles from './PageTransition.module.css'

/**
 * Anima a entrada de cada rota e devolve a página ao topo na troca.
 *
 * A chave é o caminho: mudá-la remonta o conteúdo, e é isso que faz a animação
 * rodar de novo a cada navegação. Clicar num link para a rota em que já se está
 * não remonta nada — e não deve mesmo piscar.
 */
export default function PageTransition({ children }) {
  const { pathname } = useLocation()

  useEffect(() => {
    // Sem isto, abrir uma página a partir de uma lista rolada começa no meio.
    // Salto instantâneo: rolagem suave brigaria com a animação de entrada.
    window.scrollTo({ top: 0, behavior: 'instant' })
  }, [pathname])

  return (
    <div className={styles.page} key={pathname}>
      {children}
    </div>
  )
}
