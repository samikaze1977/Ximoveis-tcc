import { createContext, useCallback, useContext, useEffect, useMemo, useRef, useState } from 'react'
import * as authService from '../services/authService'
import { ApiError, setUnauthorizedHandler } from '../services/api'
import { shouldEndSession } from '../utils/sessionExpiry'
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
  // O servidor recusou o token de uma requisição autenticada: a interface
  // avisa e pede para entrar de novo, sem redirecionar nem perder o que a
  // página guarda (os formulários vivem no estado da própria página).
  const [sessionExpired, setSessionExpired] = useState(false)

  // tokenRef acompanha a sessão no mesmo instante em que ela muda (e não só
  // depois do render): um 401 tardio do token antigo, chegando entre as duas
  // coisas, ainda seria tomado como falha da sessão aberta.
  const tokenRef = useRef(session?.accessToken)
  const signingOutRef = useRef(false)

  const endSession = useCallback(() => {
    tokenRef.current = null
    setSession(null)
    clearSession()
  }, [])

  const startSession = useCallback((response) => {
    const newSession = toSession(response)
    tokenRef.current = newSession.accessToken
    setSession(newSession)
    writeSession(newSession)
    setSessionExpired(false)
  }, [])

  const dismissSessionExpired = useCallback(() => setSessionExpired(false), [])

  const token = session?.accessToken
  const userId = session?.user?.id

  useEffect(() => {
    tokenRef.current = token
  }, [token])

  /**
   * Qualquer requisição autenticada que o servidor recuse com 401 chega aqui
   * (api.js). Só encerra a sessão se o token recusado ainda é o da sessão
   * aberta e se não é o próprio logout; ver shouldEndSession.
   */
  useEffect(() => {
    setUnauthorizedHandler((failedToken) => {
      if (
        !shouldEndSession({
          failedToken,
          currentToken: tokenRef.current,
          signingOut: signingOutRef.current,
        })
      ) {
        return
      }

      endSession()
      setSessionExpired(true)
    })

    return () => setUnauthorizedHandler(null)
  }, [endSession])

  /**
   * Grava o usuário recebido da API na sessão em andamento. A sessão também
   * mora no localStorage, então a escrita acompanha: sem ela, recarregar a
   * página traria de volta o nome e a foto anteriores.
   */
  const applyUser = useCallback((user) => {
    setSession((current) => {
      if (!current) return current

      const refreshed = { ...current, user }
      writeSession(refreshed)
      return refreshed
    })
  }, [])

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
        if (active) applyUser(user)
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
  }, [token, userId, endSession, applyUser])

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

  /**
   * "Continuar com o Google". Abre a sessão quando a API devolve uma (a conta
   * já existia, ou acabou de ser criada com CPF e telefone). Quando falta
   * completar o cadastro, não abre nada e devolve o nome e o e-mail do Google
   * para o formulário pedir o resto.
   */
  const signInWithGoogle = useCallback(
    async (data) => {
      const response = await authService.loginWithGoogle(data)

      if (response?.registration_required) {
        return { registrationRequired: true, name: response.name ?? '', email: response.email ?? '' }
      }

      startSession(response)

      return { registrationRequired: false }
    },
    [startSession],
  )

  /**
   * Atualiza a conta em sessão com o que a API acabou de gravar. Recebe o
   * usuário já devolvido pela resposta de quem salvou, em vez de buscá-lo de
   * novo: a requisição a mais não traria nada que a primeira já não tivesse.
   */
  const updateUser = useCallback(
    (user) => {
      if (user) applyUser(user)
    },
    [applyUser],
  )

  const signOut = useCallback(async () => {
    // A sessão local é encerrada mesmo se a chamada falhar: um token que o
    // servidor não conseguiu revogar ainda assim não deve seguir no navegador.
    // Marcado antes da chamada: um 401 do próprio logout (token já revogado)
    // não é "sessão expirada" e não deve abrir o aviso de novo login.
    signingOutRef.current = true

    try {
      if (token) await authService.logout(token)
    } finally {
      endSession()
      signingOutRef.current = false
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
      sessionExpired,
      dismissSessionExpired,
      signIn,
      signUp,
      signInWithGoogle,
      signOut,
      updateUser,
    }),
    [session, sessionExpired, dismissSessionExpired, signIn, signUp, signInWithGoogle, signOut, updateUser],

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
