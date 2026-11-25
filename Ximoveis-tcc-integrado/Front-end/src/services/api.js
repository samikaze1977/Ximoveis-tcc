import { SESSION_EXPIRED_CODE, SESSION_EXPIRED_MESSAGE } from '../utils/sessionExpiry'

/** A API publicada (Hostinger), fixa no site de produção. */
const PRODUCTION_API_URL = 'https://api.homelinkbr.com.br/api'

// Site publicado: a API do subdomínio, sem depender de variável no painel.
// Desenvolvimento e testes: /api, que o Vite repassa para o Laravel local.
// VITE_API_URL, se definida, vale nos dois casos.
const BASE_URL = 'https://api.homelinkbr.com.br/api'

const API_ORIGIN = (() => {
  try {
    return new URL(BASE_URL, globalThis.location?.origin || 'http://localhost').origin
  } catch {
    return ''
  }
})()

/**
 * Em produção, site e API ficam em subdomínios diferentes. O Laravel
 * grava uploads como /storage/..., então a resposta precisa apontar esse
 * caminho para a origem da API, e não para a origem do frontend.
 */
function withAbsoluteStorageUrls(value) {
  if (typeof value === 'string' && value.startsWith('/storage/')) {
    return `${API_ORIGIN}${value}`
  }

  if (Array.isArray(value)) return value.map(withAbsoluteStorageUrls)

  if (value && typeof value === 'object') {
    return Object.fromEntries(
      Object.entries(value).map(([key, item]) => [key, withAbsoluteStorageUrls(item)]),
    )
  }

  return value
}

let unauthorizedHandler = null

/**
 * O AuthContext registra aqui o que fazer quando o servidor recusa o token de
 * uma requisição autenticada. É uma ponte, e não um import do contexto, para o
 * api.js seguir sem depender de React.
 */
export function setUnauthorizedHandler(handler) {
  unauthorizedHandler = handler
}

/**
 * Erro de API já traduzido para o que a interface precisa saber: uma mensagem
 * para o usuário e, quando houver, os erros por campo devolvidos pelo Laravel.
 */
export class ApiError extends Error {
  constructor(message, { status = 0, fieldErrors = {}, code = null } = {}) {
    super(message)
    this.name = 'ApiError'
    this.status = status
    this.fieldErrors = fieldErrors
    // Código estável da API (campo `error`), quando houver: permite a interface
    // reagir a um caso específico sem depender do texto da mensagem.
    this.code = code
  }
}

// Texto para quem usa o site: nada de "API". O motivo técnico vai pro console.
const NETWORK_ERROR_MESSAGE =
  'Não foi possível conectar ao servidor agora. Confira sua internet e tente de novo em instantes.'
const UNEXPECTED_ERROR_MESSAGE = 'Ocorreu um erro inesperado. Tente novamente.'
const TOO_MANY_REQUESTS_MESSAGE =
  'Muitas tentativas seguidas. Aguarde um minuto antes de tentar de novo.'
const SERVER_ERROR_MESSAGE =
  'O servidor falhou ao processar a requisição. Tente novamente em instantes.'
const TOO_LARGE_MESSAGE =
  'O envio passou do limite do servidor. Confira o tamanho das fotos e do modelo 3D.'
const UNREADABLE_RESPONSE_MESSAGE =
  'O servidor respondeu de um jeito inesperado e nada foi confirmado. Tente novamente.'

/**
 * O Laravel devolve `errors` como `{ campo: [msg1, msg2] }`, mas o formulário
 * exibe uma mensagem por campo.
 */
function flattenFieldErrors(errors) {
  if (!errors) return {}

  return Object.fromEntries(
    Object.entries(errors).map(([field, messages]) => [
      field,
      Array.isArray(messages) ? messages[0] : messages,
    ]),
  )
}

/** Sinal de corpo que não é JSON (diferente de um JSON `null` de verdade). */
const UNREADABLE = Symbol('corpo ilegível')

async function parseBody(response) {
  try {
    return await response.json()
  } catch {
    // Respostas 500 do Laravel podem vir em HTML quando o APP_DEBUG está ligado.
    return UNREADABLE
  }
}

/**
 * O limitador de tentativas responde "Too Many Attempts." em inglês; o restante
 * das mensagens da API já vem pronto para exibição.
 *
 * Nos 5xx a mensagem do Laravel é interna ("Server Error" quando o APP_DEBUG
 * está desligado, o texto da exceção quando está ligado, "Service Unavailable"
 * em modo de manutenção): nunca serve para o usuário final, então é substituída.
 *
 * A exceção é a resposta que a própria API marcou com `error`, um código estável
 * que só existe em erros tratados de propósito — aí a mensagem foi escrita para
 * ser lida pelo usuário e passa adiante.
 */
function messageFor(response, data) {
  // O limite de tentativas de login (`error: too_many_login_attempts`) diz em
  // quantos segundos tentar de novo; o do Laravel ("Too Many Attempts.") não.
  if (response.status === 429) {
    return data?.error && data?.message ? data.message : TOO_MANY_REQUESTS_MESSAGE
  }
  // envio acima do post_max_size do PHP: o Laravel responde em inglês
  if (response.status === 413) return TOO_LARGE_MESSAGE
  if (response.status >= 500) {
    return data?.error && data?.message ? data.message : SERVER_ERROR_MESSAGE
  }

  return data?.message || UNEXPECTED_ERROR_MESSAGE
}

/**
 * Envio de arquivo exige multipart, e o navegador só monta o cabeçalho correto
 * — com o `boundary` — se o Content-Type não for definido à mão. Por isso o
 * FormData passa cru e sem cabeçalho, enquanto o restante vira JSON.
 */
function isFormData(body) {
  return typeof FormData !== 'undefined' && body instanceof FormData
}

export async function apiRequest(path, { method = 'GET', body, token } = {}) {
  let response

  const multipart = isFormData(body)

  try {
    response = await fetch(`${BASE_URL}${path}`, {
      method,
      headers: {
        Accept: 'application/json',
        ...(body && !multipart ? { 'Content-Type': 'application/json' } : {}),
        ...(token ? { Authorization: `Bearer ${token}` } : {}),
      },
      body: multipart ? body : body ? JSON.stringify(body) : undefined,
    })
  } catch (error) {
    console.warn(`Sem resposta de ${BASE_URL}${path}: confira se a API está rodando.`, error)
    throw new ApiError(NETWORK_ERROR_MESSAGE)
  }

  const parsed = await parseBody(response)
  const data = parsed === UNREADABLE ? null : parsed

  if (!response.ok) {
    // 401 numa requisição que levou token: o servidor recusou a credencial da
    // sessão (expirou ou foi revogada). Sem token (login, cadastro) o 401 é só
    // "credencial inválida" e segue como erro comum, assim como 403, 5xx e a
    // falta de rede, que nunca encerram a sessão.
    if (response.status === 401 && token) {
      try {
        unauthorizedHandler?.(token)
      } catch {
        // o aviso à sessão nunca pode esconder o erro da requisição
      }

      throw new ApiError(SESSION_EXPIRED_MESSAGE, {
        status: 401,
        code: SESSION_EXPIRED_CODE,
      })
    }

    throw new ApiError(messageFor(response, data), {
      status: response.status,
      fieldErrors: flattenFieldErrors(data?.errors),
      code: data?.error ?? null,
    })
  }

  // Toda rota da API responde em JSON. Um "200" com corpo ilegível é aviso do
  // PHP impresso antes da resposta (ex.: envio acima do post_max_size): tratar
  // como sucesso faria a tela dizer "publicado" sem nada ter sido gravado.
  if (parsed === UNREADABLE) {
    throw new ApiError(UNREADABLE_RESPONSE_MESSAGE, { status: response.status })
  }

  return withAbsoluteStorageUrls(data)
}
