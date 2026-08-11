import { createContext, useCallback, useContext, useEffect, useMemo, useState } from 'react'
import * as authService from '../services/authService'
import { ApiError } from '../services/api'
import { clearSession, readSession, writeSession } from './authStorage'

const AuthContext = createContext(null)

/**
 * O backend atual só devolve `{ message, access_token, token_type }` no login
 * e no cadastro — sem o usuário e sem um token de admin separado. `user` é
 * preenchido à parte (ver `signUp`/`signIn`) e `isAdmin` vem de uma sonda
 * assíncrona, então começam nulos aqui.
 */
function toSession(response, user = null, isAdmin = false) {
  return {
    user,
    accessToken: response.access_token,
    isAdmin,
  }
}

export function AuthProvider({ children }) {
  const [session, setSession] = useState(readSession)

  const endSession = useCallback(() => {
    setSession(null)
    clearSession()
  }, [])

  const startSession = useCallback((response, user, isAdmin) => {
    const newSession = toSession(response, user, isAdmin)
    setSession(newSession)
    writeSession(newSession)
  }, [])

  const token = session?.accessToken

  /**
   * A sessão vem do localStorage, que ninguém revalida ao recarregar a página.
   * Sem esta conferência, um token revogado (logout em outra aba) ou expirado
   * continuaria exibindo o usuário como autenticado por tempo indeterminado.
   *
   * Sem uma rota "/me", não há como validar o token pelo id do usuário (o
   * backend também não devolve isso). `checkIsAdmin` reaproveita `GET /users`
   * pelo mesmo motivo descrito em authService: 401 informa que o token não é
   * mais válido, 403/200 confirmam que é e revelam a ability atual.
   */
  useEffect(() => {
    if (!token) return undefined

    let active = true

    authService
      .checkIsAdmin(token)
      .then((isAdmin) => {
        if (!active) return

        setSession((current) => {
          if (!current || current.isAdmin === isAdmin) return current

          const refreshed = { ...current, isAdmin }
          writeSession(refreshed)
          return refreshed
        })
      })
      .catch((error) => {
        // Só o servidor recusando o token encerra a sessão. API fora do ar não
        // deve deslogar quem tem credencial válida.
        if (!active || !(error instanceof ApiError)) return

        if (error.status === 401) endSession()
      })

    return () => {
      active = false
    }
  }, [token, endSession])

  const signIn = useCallback(
    async (credentials) => {
      const response = await authService.login(credentials)
      const isAdmin = await authService.checkIsAdmin(response.access_token)
      // O login não devolve o usuário; sem e-mail/CPF certo (a tela aceita os
      // dois num campo só) não dá pra montar nem um nome pro cabeçalho.
      startSession(response, null, isAdmin)
    },
    [startSession],
  )

  const signUp = useCallback(
    async (data) => {
      const response = await authService.register(data)
      // Quem acabou de se cadastrar nunca é admin: virar admin exige uma ação
      // separada de quem já é (POST /admins), que o cadastro não dispara.
      startSession(response, { name: data.name, email: data.email }, false)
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
      isAdmin: Boolean(session?.isAdmin),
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
