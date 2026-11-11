import test from 'node:test'
import assert from 'node:assert/strict'

import * as authService from '../src/services/authService.js'
import { ApiError } from '../src/services/api.js'

function stubFetch(impl) {
  const calls = []
  globalThis.fetch = async (url, options) => {
    calls.push({ url, options, body: options.body ? JSON.parse(options.body) : undefined })
    return impl(url, options)
  }
  return calls
}

const jsonRes = (body, status = 200) => ({
  ok: status >= 200 && status < 300,
  status,
  json: async () => body,
})

// ─────────────── login: campo único de identificação ───────────────

test('login envia e-mail normalizado quando o identificador é um e-mail', async () => {
  const calls = stubFetch(() => jsonRes({ access_token: 'tok' }))

  await authService.login({ identifier: '  Maria@Example.COM  ', password: 'senhaSegura1' })

  assert.equal(calls[0].url, '/api/users/login')
  assert.deepEqual(calls[0].body, { email: 'maria@example.com', password: 'senhaSegura1' })
})

test('login envia cpf só com dígitos quando o identificador é um CPF', async () => {
  const calls = stubFetch(() => jsonRes({ access_token: 'tok' }))

  await authService.login({ identifier: '529.982.247-25', password: 'senhaSegura1' })

  assert.deepEqual(calls[0].body, { cpf: '52998224725', password: 'senhaSegura1' })
})

test('login não envia email e cpf ao mesmo tempo', async () => {
  const calls = stubFetch(() => jsonRes({}))

  await authService.login({ identifier: '52998224725', password: 'x' })
  assert.equal(calls[0].body.email, undefined)

  await authService.login({ identifier: 'maria@example.com', password: 'x' })
  assert.equal(calls[1].body.cpf, undefined)
})

// ─────────────── cadastro ───────────────

test('register normaliza o e-mail e usa os nomes de campo da API', async () => {
  const calls = stubFetch(() => jsonRes({}, 201))

  await authService.register({
    name: 'Maria Silva',
    cpf: '52998224725',
    email: '  Maria@Example.COM  ',
    phoneNumber: '11988887777',
    password: 'senhaSegura1',
    passwordConfirmation: 'senhaSegura1',
  })

  assert.equal(calls[0].url, '/api/users')
  assert.deepEqual(calls[0].body, {
    name: 'Maria Silva',
    cpf: '52998224725',
    email: 'maria@example.com',
    phone_number: '11988887777',
    password: 'senhaSegura1',
    password_confirmation: 'senhaSegura1',
  })
})

// ─────────────── sessão ───────────────

test('logout envia o token no header Authorization', async () => {
  const calls = stubFetch(() => jsonRes({}))

  await authService.logout('abc123')

  assert.equal(calls[0].url, '/api/users/logout')
  assert.equal(calls[0].options.method, 'POST')
  assert.equal(calls[0].options.headers.Authorization, 'Bearer abc123')
})

test('fetchUser consulta a rota protegida do próprio usuário', async () => {
  const calls = stubFetch(() => jsonRes({ id: 7, name: 'Maria' }))

  const user = await authService.fetchUser(7, 'abc123')

  assert.equal(calls[0].url, '/api/users/7')
  assert.equal(calls[0].options.method, 'GET')
  assert.equal(calls[0].options.headers.Authorization, 'Bearer abc123')
  assert.equal(user.name, 'Maria')
})

test('fetchUser propaga 401 como ApiError para a sessão poder ser encerrada', async () => {
  stubFetch(() => jsonRes({ message: 'Unauthenticated.' }, 401))

  await assert.rejects(() => authService.fetchUser(7, 'token-revogado'), (error) => {
    assert.ok(error instanceof ApiError)
    assert.equal(error.status, 401)
    return true
  })
})
