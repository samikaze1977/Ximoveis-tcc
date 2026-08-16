import { createContext, useCallback, useContext, useEffect, useMemo, useState } from 'react'
import * as authService from '../services/authService'
import { ApiError } from '../services/api'
import { clearSession, readSession, writeSession } from './authStorage'

const AuthContext = createContext(null)

function toSession(response) {
  return {
    user: response.user,
    accessToken: response.access_token,
  }
}

export function AuthProvider({ children }) {
  const [session, setSession] = useState(readSession)

  const endSession = useCallback(() => {
    setSession(null)
    clearSession()
  }, [])

  const startSession = useCallback((response) => {
    const newSession = toSession(response)
    setSession(newSession)
    writeSession(newSession)
  }, [])

  const token = session?.accessToken
  const userId = session?.user?.id

  /**
   * A sessão vem do localStorage, que ninguém revalida ao recarregar a página.
   * Sem esta conferência, um token revogado (logout em outra aba) ou expirado
   * continuaria exibindo o usuário como autenticado por tempo indeterminado.
   */
  useEffect(() => {
    if (!token) return undefined

    if (!userId) {
      endSession()
      return undefined
    }

    let active = true

    authService
      .fetchUser(userId, token)
      .then((user) => {
        if (!active) return

        setSession((current) => {
          if (!current) return current

          const refreshed = { ...current, user }
          writeSession(refreshed)
          return refreshed
        })
      })
      .catch((error) => {
        // Só o servidor recusando o token encerra a sessão. API fora do ar não
        // deve deslogar quem tem credencial válida.
        //
        // 403 conta como recusa: nesta rota ele significa que o token não
        // corresponde ao usuário guardado na sessão, e uma sessão de dono
        // válido nunca chega a esse estado. Tratá-lo como falha comum deixaria
        // a sessão presa, sem nunca se recuperar.
        if (!active || !(error instanceof ApiError)) return

        if (error.status === 401 || error.status === 403) endSession()
      })

    return () => {
      active = false
    }
  }, [token, userId, endSession])

  const signIn = useCallback(
    async (credentials) => {
      startSession(await authService.login(credentials))
    },
    [startSession],
  )

  const signUp = useCallback(
    async (data) => {
      startSession(await authService.register(data))
    },
    [startSession],
  )

  const signOut = useCallback(async () => {
    // A sessão local é encerrada mesmo se a chamada falhar: um token que o
    // servidor não conseguiu revogar ainda assim não deve seguir no navegador.
    try {
      if (token) await authService.logout(token)
    } finally {
      endSession()
    }
  }, [token, endSession])

  const value = useMemo(
    () => ({
      user: session?.user ?? null,
      accessToken: session?.accessToken ?? null,
      // A condição de admin vem do próprio usuário, e não do token: admin e
      // usuário comum recebem o token na mesma chave, distinguidos apenas pelo
      // nome guardado no servidor. Vindo em `user`, ela sobrevive ao recarregar
      // a página, quando a sessão é revalidada por GET /users/{id}.
      isAdmin: Boolean(session?.user?.is_admin),
      isAuthenticated: Boolean(session?.accessToken),
      signIn,
      signUp,
      signOut,
    }),
    [session, signIn, signUp, signOut],
  )

  return <AuthContext.Provider value={value}>{children}</AuthContext.Provider>
}

export function useAuth() {
  const context = useContext(AuthContext)

  if (!context) {
    throw new Error('useAuth precisa ser usado dentro de um AuthProvider')
  }

  return context
}
