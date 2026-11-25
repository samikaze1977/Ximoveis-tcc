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

  writeSession({ user: { id: 1, name: 'Maria' }, accessToken: 'tok', adminToken: null })

  assert.equal(readSession().accessToken, 'tok')
  assert.equal(readSession().user.name, 'Maria')
})

test('clearSession remove a sessão do navegador', async () => {
  const store = installLocalStorage()
  const { clearSession, readSession, writeSession } = await loadStorage(2)

  writeSession({ user: { id: 1 }, accessToken: 'tok', adminToken: null })
  clearSession()

  assert.equal(readSession(), null)
  assert.equal(store.has(STORAGE_KEY), false)
})

test('sessão corrompida não derruba a aplicação', async () => {
  installLocalStorage({ [STORAGE_KEY]: '{json quebrado' })
  const { readSession } = await loadStorage(3)

  assert.equal(readSession(), null)
})

test('sessão sem usuário é descartada', async () => {
  // Regressão: um JSON válido em formato inesperado passava pelo parse, deixava
  // `isAuthenticated` verdadeiro com `user` nulo, e o cabeçalho derrubava a
  // página ao ler o nome. O efeito que encerraria a sessão só roda depois.
  installLocalStorage({ [STORAGE_KEY]: '{"accessToken":"abc123","adminToken":null}' })
  const { readSession } = await loadStorage(5)

  assert.equal(readSession(), null)
})

test('sessão com usuário sem id é descartada', async () => {
  installLocalStorage({ [STORAGE_KEY]: '{"accessToken":"abc123","user":{"name":"Maria"}}' })
  const { readSession } = await loadStorage(6)

  assert.equal(readSession(), null)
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

test('o CPF completo não fica guardado no navegador, nem de sessões antigas', async () => {
  const { readSession, writeSession } = await import('../src/context/authStorage.js')
  const store = new Map()
  globalThis.window = {
    localStorage: {
      getItem: (key) => store.get(key) ?? null,
      setItem: (key, value) => store.set(key, String(value)),
      removeItem: (key) => store.delete(key),
    },
  }

  writeSession({ accessToken: '1|abc', user: { id: 7, name: 'Ana', cpf: '52998224725', cpf_masked: '***.982.247-**' } })
  const saved = [...store.values()][0]

  assert.ok(!saved.includes('52998224725'))
  assert.equal(JSON.parse(saved).user.cpf_masked, '***.982.247-**')

  // sessão gravada antes da mudança, ainda com o CPF: sai na leitura
  store.set([...store.keys()][0], JSON.stringify({ accessToken: '1|abc', user: { id: 7, cpf: '52998224725' } }))
  assert.equal(readSession()?.user?.cpf, undefined)
})
