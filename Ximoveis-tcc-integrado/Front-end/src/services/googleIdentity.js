import { apiRequest } from './api'

/**
 * Carrega o Google Identity Services, a biblioteca do botão "Continuar com o
 * Google". Ela só existe como script do próprio Google (não há pacote npm), e
 * é baixada uma vez, na primeira vez em que um modal de login a pede.
 *
 * O ID do cliente OAuth vem do back-end (GOOGLE_CLIENT_ID no Backend/.env, via
 * GET /users/google/config): configurar o Google é colocar uma chave num lugar
 * só. VITE_GOOGLE_CLIENT_ID, se existir, tem prioridade (útil para testar).
 *
 * O botão devolve ao navegador um token de identidade (`credential`). O token
 * não é conferido aqui: vai para a API, que o confirma com o Google antes de
 * abrir a sessão (GoogleAuthService, no back-end).
 */

const SCRIPT_URL = 'https://accounts.google.com/gsi/client'

let clientIdPromise = null
// Preenchido pela resposta da API: GOOGLE_CLIENT_ID tem algo que não é um ID de cliente.
let misconfigured = false

/** O back-end recusou o GOOGLE_CLIENT_ID por não ter o formato de um ID de cliente. */
export function googleIdIsMisconfigured() {
  return misconfigured
}

/**
 * O ID do cliente OAuth, ou '' quando o login com o Google não está
 * configurado (ou a API não respondeu: o botão simplesmente não aparece e o
 * login por e-mail e CPF segue igual).
 */
export function googleClientId() {
  const fromBuild = (import.meta.env?.VITE_GOOGLE_CLIENT_ID ?? '').trim()

  if (fromBuild) return Promise.resolve(fromBuild)

  if (!clientIdPromise) {
    clientIdPromise = apiRequest('/users/google/config')
      .then((config) => {
        misconfigured = Boolean(config?.misconfigured)

        return config?.enabled && config.client_id ? String(config.client_id) : ''
      })

      .catch(() => {
        // falha de rede: a próxima abertura do modal pergunta de novo
        clientIdPromise = null
        return ''
      })
  }

  return clientIdPromise
}

let scriptPromise = null

/** Resolve com `google.accounts.id` quando o script do Google estiver pronto. */
export function loadGoogleIdentity() {
  if (window.google?.accounts?.id) return Promise.resolve(window.google.accounts.id)

  if (!scriptPromise) {
    scriptPromise = new Promise((resolve, reject) => {
      const script = document.createElement('script')

      script.src = SCRIPT_URL
      script.async = true
      script.defer = true
      script.onload = () =>
        window.google?.accounts?.id
          ? resolve(window.google.accounts.id)
          : reject(new Error('O script do Google carregou incompleto'))
      script.onerror = () => {
        // falha de rede: a próxima abertura do modal tenta de novo
        scriptPromise = null
        script.remove()
        reject(new Error('Não foi possível carregar o login do Google'))
      }

      document.head.appendChild(script)
    })
  }

  return scriptPromise
}
