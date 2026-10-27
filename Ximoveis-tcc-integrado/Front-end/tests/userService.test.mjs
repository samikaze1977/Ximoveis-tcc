import test from 'node:test'
import assert from 'node:assert/strict'

import * as userService from '../src/services/userService.js'

function stubFetch(impl) {
  const calls = []
  globalThis.fetch = async (url, options) => {
    calls.push({ url, options })
    return impl(url, options)
  }
  return calls
}

const jsonRes = (body, status = 200) => ({
  ok: status >= 200 && status < 300,
  status,
  json: async () => body,
})

test('o resumo da conta vai autenticado', async () => {
  const calls = stubFetch(() => jsonRes({ properties: 2, services: 1, favorites: 5 }))

  const summary = await userService.fetchAccountSummary(7, 'tok')

  assert.equal(calls[0].url, '/api/users/7/summary')
  assert.equal(calls[0].options.headers.Authorization, 'Bearer tok')
  assert.deepEqual(summary, { properties: 2, services: 1, favorites: 5 })
})

/**
 * O PHP não faz o parse de multipart em PUT, então a edição sai como POST com o
 * método declarado no corpo. Sem isso os campos chegariam vazios à API.
 */
test('salvar o perfil vai como POST com o método declarado no corpo', async () => {
  const calls = stubFetch(() => jsonRes({ user: { id: 7 } }))

  const payload = new FormData()
  payload.append('name', 'Maria Silva')

  await userService.updateProfile(7, payload, 'tok')

  assert.equal(calls[0].url, '/api/users/7')
  assert.equal(calls[0].options.method, 'POST')
  assert.equal(payload.get('_method'), 'PUT')
})

/**
 * O navegador só monta o Content-Type de multipart — com o `boundary` — se ele
 * não for definido à mão; o FormData tem de passar cru.
 */
test('o envio do perfil não declara Content-Type', async () => {
  const calls = stubFetch(() => jsonRes({ user: { id: 7 } }))

  const payload = new FormData()
  payload.append('avatar', new Blob(['x']), 'eu.jpg')

  await userService.updateProfile(7, payload, 'tok')

  assert.equal(calls[0].options.headers['Content-Type'], undefined)
  assert.equal(calls[0].options.body, payload)
})

test('a recusa da API vira erro, e não um sucesso silencioso', async () => {
  stubFetch(() => jsonRes({ message: 'Acesso negado' }, 403))

  await assert.rejects(() => userService.fetchAccountSummary(7, 'tok'), { status: 403 })
})
