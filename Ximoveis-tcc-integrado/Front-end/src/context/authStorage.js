const STORAGE_KEY = 'imovelhub.session'

/**
 * Um JSON válido em formato inesperado — sessão de uma versão anterior, escrita
 * interrompida, edição manual — passa pelo `JSON.parse` e só quebra no render:
 * `isAuthenticated` fica verdadeiro, `user` fica nulo e o cabeçalho estoura ao
 * ler o nome, deixando a página em branco. O guarda que encerraria a sessão
 * mora em um efeito, que só roda depois desse render.
 *
 * Conferir o formato aqui transforma o caso em "não há sessão", que a aplicação
 * já sabe tratar.
 */
function isUsableSession(session) {
  return Boolean(
    session &&
      typeof session === 'object' &&
      typeof session.accessToken === 'string' &&
      session.accessToken &&
      session.user &&
      typeof session.user === 'object' &&
      session.user.id != null,
  )
}

/**
 * Isola o acesso ao localStorage: navegadores em modo privativo podem lançar
 * exceção ao gravar, e uma sessão corrompida não deve derrubar a aplicação.
 */
/**
 * O CPF completo não fica no navegador: a API já não o manda (vai o
 * `cpf_masked`), e uma sessão gravada antes disso perde o campo aqui.
 */
function withoutCpf(session) {
  if (!session?.user || !('cpf' in session.user)) return session

  const user = { ...session.user }
  delete user.cpf
  return { ...session, user }
}

export function readSession() {
  try {
    const stored = window.localStorage.getItem(STORAGE_KEY)
    if (!stored) return null

    const session = withoutCpf(JSON.parse(stored))
    return isUsableSession(session) ? session : null
  } catch {
    return null
  }
}

export function writeSession(session) {
  try {
    window.localStorage.setItem(STORAGE_KEY, JSON.stringify(withoutCpf(session)))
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
