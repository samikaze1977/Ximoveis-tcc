const BASE_URL = import.meta.env?.VITE_API_URL || '/api'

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

const NETWORK_ERROR_MESSAGE =
  'Não foi possível conectar ao servidor. Verifique se a API está no ar.'
const UNEXPECTED_ERROR_MESSAGE = 'Ocorreu um erro inesperado. Tente novamente.'
const TOO_MANY_REQUESTS_MESSAGE =
  'Muitas tentativas seguidas. Aguarde um minuto antes de tentar de novo.'
const SERVER_ERROR_MESSAGE =
  'O servidor falhou ao processar a requisição. Tente novamente em instantes.'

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

async function parseBody(response) {
  try {
    return await response.json()
  } catch {
    // Respostas 500 do Laravel podem vir em HTML quando o APP_DEBUG está ligado.
    return null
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
  if (response.status === 429) return TOO_MANY_REQUESTS_MESSAGE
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
  } catch {
    throw new ApiError(NETWORK_ERROR_MESSAGE)
  }

  const data = await parseBody(response)

  if (!response.ok) {
    throw new ApiError(messageFor(response, data), {
      status: response.status,
      fieldErrors: flattenFieldErrors(data?.errors),
      code: data?.error ?? null,
    })
  }

  return data
}
