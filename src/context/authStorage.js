const STORAGE_KEY = 'imovelhub.session'

/**
 * Um JSON válido em formato inesperado — sessão de uma versão anterior, escrita
 * interrompida, edição manual — passa pelo `JSON.parse` e só quebra no render:
 * `isAuthenticated` fica verdadeiro e o cabeçalho estoura ao ler algum campo
 * ausente, deixando a página em branco. O guarda que encerraria a sessão mora
 * em um efeito, que só roda depois desse render.
 *
 * Conferir o formato aqui transforma o caso em "não há sessão", que a aplicação
 * já sabe tratar. `user` não entra na checagem: o backend atual não devolve o
 * usuário logado (nem no login/cadastro, nem numa rota "/me"), então a sessão
 * é válida só com o token.
 */
function isUsableSession(session) {
  return Boolean(
    session &&
      typeof session === 'object' &&
      typeof session.accessToken === 'string' &&
      session.accessToken,
  )
}

/**
 * Isola o acesso ao localStorage: navegadores em modo privativo podem lançar
 * exceção ao gravar, e uma sessão corrompida não deve derrubar a aplicação.
 */
export function readSession() {
  try {
    const stored = window.localStorage.getItem(STORAGE_KEY)
    if (!stored) return null

    const session = JSON.parse(stored)
    return isUsableSession(session) ? session : null
  } catch {
    return null
  }
}

export function writeSession(session) {
  try {
    window.localStorage.setItem(STORAGE_KEY, JSON.stringify(session))
  } catch {
    // Sessão apenas em memória é melhor do que impedir o login.
  }
}

export function clearSession() {
  try {
    window.localStorage.removeItem(STORAGE_KEY)
  } catch {
    // Nada a fazer: o estado em memória já foi limpo pelo chamador.
  }
}
