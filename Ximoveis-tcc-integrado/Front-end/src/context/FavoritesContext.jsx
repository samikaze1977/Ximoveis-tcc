import {
  createContext,
  useCallback,
  useContext,
  useEffect,
  useMemo,
  useRef,
  useState,
} from 'react'
import { useAuth } from './AuthContext'
import * as favoriteService from '../services/favoriteService'

/**
 * O coração aparece em todo card, em páginas diferentes, e precisa contar a
 * mesma história em todas: favoritar na vitrine tem de deixar o anúncio cheio
 * quando ele reaparece na busca. Por isso o conjunto de anúncios salvos mora
 * aqui, acima das páginas, e não no estado de cada card.
 *
 * Só ids: o que desenha o card vem do próprio anúncio, que a página já
 * carregou. Guardar o anúncio inteiro duplicaria esse dado sem ninguém pedir.
 */
const FavoritesContext = createContext(null)

export function FavoritesProvider({ children }) {
  const { accessToken } = useAuth()
  const [ids, setIds] = useState(() => new Set())
  const [isLoaded, setIsLoaded] = useState(false)

  // O conjunto é lido dentro do toggle, que não pode depender do estado sem
  // ficar preso ao valor do render em que o clique foi registrado.
  const idsRef = useRef(ids)
  useEffect(() => {
    idsRef.current = ids
  }, [ids])

  // Um clique por anúncio de cada vez: dois cliques seguidos disparariam um
  // POST e um DELETE que podem chegar ao servidor fora de ordem, e o estado
  // gravado seria o do primeiro clique.
  const pendingRef = useRef(new Set())

  /**
   * Sair da conta esvazia a lista: os favoritos são de quem estava logado, e
   * deixá-los na tela mostraria o coração cheio para a próxima pessoa.
   */
  useEffect(() => {
    if (!accessToken) {
      setIds(new Set())
      setIsLoaded(false)
      return undefined
    }

    let active = true

    favoriteService
      .fetchFavorites(accessToken)
      .then((response) => {
        if (!active) return

        setIds(new Set((response?.data ?? []).map((advertisement) => advertisement.id)))
        setIsLoaded(true)
      })
      .catch(() => {
        // Falhar aqui não quebra a navegação: sem a lista da conta, cada card
        // se guia pelo estado que veio junto com o próprio anúncio.
      })

    return () => {
      active = false
    }
  }, [accessToken])

  const applyFavorite = useCallback((id, favorite) => {
    setIds((current) => {
      const next = new Set(current)

      if (favorite) next.add(id)
      else next.delete(id)

      return next
    })
  }, [])

  const toggleFavorite = useCallback(
    async (advertisementId) => {
      const id = Number(advertisementId)

      if (!accessToken || pendingRef.current.has(id)) return

      pendingRef.current.add(id)

      // O coração vira no clique e volta se o servidor recusar. Esperar a
      // resposta para pintar deixaria uma pausa visível a cada toque.
      const wasFavorite = idsRef.current.has(id)
      applyFavorite(id, !wasFavorite)

      try {
        if (wasFavorite) await favoriteService.removeFavorite(id, accessToken)
        else await favoriteService.addFavorite(id, accessToken)
      } catch {
        applyFavorite(id, wasFavorite)
      } finally {
        pendingRef.current.delete(id)
      }
    },
    [accessToken, applyFavorite],
  )

  /**
   * `fallback` é o que a API informou junto com o anúncio (`is_favorited`).
   * Enquanto a lista da conta não chega, é ele que pinta o coração — sem isso o
   * ícone piscaria de vazio para cheio a cada página carregada.
   */
  const isFavorite = useCallback(
    (advertisementId, fallback = false) =>
      isLoaded ? ids.has(Number(advertisementId)) : Boolean(fallback),
    [ids, isLoaded],
  )

  const value = useMemo(
    () => ({ isFavorite, toggleFavorite, count: ids.size, isLoaded }),
    [isFavorite, toggleFavorite, ids, isLoaded],
  )

  return <FavoritesContext.Provider value={value}>{children}</FavoritesContext.Provider>
}

export function useFavorites() {
  const context = useContext(FavoritesContext)

  if (!context) {
    throw new Error('useFavorites precisa ser usado dentro de um FavoritesProvider')
  }

  return context
}
