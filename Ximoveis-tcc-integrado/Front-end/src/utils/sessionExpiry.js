/**
 * Regras da sessão expirada, separadas do AuthContext para serem testadas sem
 * navegador.
 */

export const SESSION_EXPIRED_MESSAGE = 'Sua sessão expirou. Entre novamente para continuar.'

/** Código do ApiError para 401 em requisição que levou token. */
export const SESSION_EXPIRED_CODE = 'session_expired'

/**
 * Um 401 vindo de uma requisição autenticada encerra a sessão? Só quando:
 * - o token recusado é o da sessão que está aberta agora: uma resposta atrasada
 *   de um token antigo (a pessoa já entrou de novo) não pode derrubar a nova;
 * - não há logout em andamento: o servidor já ter revogado o token ao sair não é
 *   "sessão expirada".
 *
 * Credencial inválida no login (a requisição não leva token) e falha de rede
 * (sem resposta) nem chegam aqui.
 */
export function shouldEndSession({ failedToken, currentToken, signingOut }) {
  if (signingOut) return false
  if (!failedToken || !currentToken) return false

  return failedToken === currentToken
}
