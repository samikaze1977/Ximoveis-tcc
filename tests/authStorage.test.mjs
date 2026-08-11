import test from 'node:test'
import assert from 'node:assert/strict'

const STORAGE_KEY = 'imovelhub.session'

function installLocalStorage(initial = {}, { throwOnWrite = false } = {}) {
  const store = new Map(Object.entries(initial))

  globalThis.window = {
    localStorage: {
      getItem: (key) => (store.has(key) ? store.get(key) : null),
      setItem: (key, value) => {
        if (throwOnWrite) throw new Error('QuotaExceededError')
        store.set(key, value)
      },
      removeItem: (key) => store.delete(key),
    },
  }

  return store
}

// Cada teste precisa de um módulo novo porque o localStorage é lido no momento
// da chamada, mas o objeto `window` é global.
async function loadStorage(cacheBuster) {
  return import(`../src/context/authStorage.js?v=${cacheBuster}`)
}

test('grava e relê a sessão', async () => {
  installLocalStorage()
  const { readSession, writeSession } = await loadStorage(1)

  assert.equal(readSession(), null)

  writeSession({ user: { name: 'Maria' }, accessToken: 'tok', isAdmin: false })

  assert.equal(readSession().accessToken, 'tok')
  assert.equal(readSession().user.name, 'Maria')
})

test('clearSession remove a sessão do navegador', async () => {
  const store = installLocalStorage()
  const { clearSession, readSession, writeSession } = await loadStorage(2)

  writeSession({ user: null, accessToken: 'tok', isAdmin: false })
  clearSession()

  assert.equal(readSession(), null)
  assert.equal(store.has(STORAGE_KEY), false)
})

test('sessão corrompida não derruba a aplicação', async () => {
  installLocalStorage({ [STORAGE_KEY]: '{json quebrado' })
  const { readSession } = await loadStorage(3)

  assert.equal(readSession(), null)
})

test('sessão sem usuário continua válida', async () => {
  // O backend atual não devolve o usuário no login/cadastro (nem uma rota
  // "/me" para buscá-lo depois), então uma sessão só com o token é o caso
  // normal, não uma regressão.
  installLocalStorage({ [STORAGE_KEY]: '{"accessToken":"abc123","isAdmin":false}' })
  const { readSession } = await loadStorage(5)

  assert.equal(readSession().accessToken, 'abc123')
})

test('sessão com usuário sem id continua válida', async () => {
  // Ver nota acima: sem uma rota que devolva o usuário logado, não há id para
  // exigir aqui.
  installLocalStorage({ [STORAGE_KEY]: '{"accessToken":"abc123","user":{"name":"Maria"}}' })
  const { readSession } = await loadStorage(6)

  assert.equal(readSession().user.name, 'Maria')
})

test('sessão sem token é descartada', async () => {
  installLocalStorage({ [STORAGE_KEY]: '{"user":{"id":1,"name":"Maria"}}' })
  const { readSession } = await loadStorage(7)

  assert.equal(readSession(), null)
})

test('JSON válido que não é objeto é descartado', async () => {
  installLocalStorage({ [STORAGE_KEY]: '"uma string qualquer"' })
  const { readSession } = await loadStorage(8)

  assert.equal(readSession(), null)
})

test('falha de escrita não interrompe o login', async () => {
  // Navegador em modo privativo pode lançar ao gravar; a sessão em memória
  // ainda vale mais do que impedir a entrada.
  installLocalStorage({}, { throwOnWrite: true })
  const { writeSession } = await loadStorage(4)

  assert.doesNotThrow(() => writeSession({ user: { id: 1 }, accessToken: 'tok' }))
})
