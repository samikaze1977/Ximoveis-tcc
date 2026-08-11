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

test('checkIsAdmin consulta GET /users com o token', async () => {
  const calls = stubFetch(() => jsonRes({ data: [] }))

  await authService.checkIsAdmin('abc123')

  assert.equal(calls[0].url, '/api/users')
  assert.equal(calls[0].options.method, 'GET')
  assert.equal(calls[0].options.headers.Authorization, 'Bearer abc123')
})

test('checkIsAdmin retorna true quando a API responde 200 (token de admin)', async () => {
  stubFetch(() => jsonRes({ data: [] }))

  assert.equal(await authService.checkIsAdmin('admin-token'), true)
})

test('checkIsAdmin retorna false quando a API responde 403 (token comum)', async () => {
  stubFetch(() => jsonRes({ message: 'Acesso negado' }, 403))

  assert.equal(await authService.checkIsAdmin('user-token'), false)
})

test('checkIsAdmin propaga 401 como ApiError para a sessão poder ser encerrada', async () => {
  stubFetch(() => jsonRes({ message: 'Unauthenticated.' }, 401))

  await assert.rejects(() => authService.checkIsAdmin('token-revogado'), (error) => {
    assert.ok(error instanceof ApiError)
    assert.equal(error.status, 401)
    return true
  })
})
