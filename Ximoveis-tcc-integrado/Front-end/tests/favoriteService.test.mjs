import test from 'node:test'
import assert from 'node:assert/strict'

import * as favoriteService from '../src/services/favoriteService.js'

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

const authorization = (call) => call.options.headers.Authorization

test('a lista de favoritos vai autenticada', async () => {
  const calls = stubFetch(() => jsonRes({ data: [] }))

  await favoriteService.fetchFavorites('tok')

  assert.equal(calls[0].url, '/api/favorites')
  assert.equal(authorization(calls[0]), 'Bearer tok')
})

/**
 * O dono do favorito é o do token; o corpo carrega só o anúncio. Enviar um id
 * de usuário daqui abriria a lista de uma conta para outra.
 */
test('favoritar envia apenas o anúncio, com o token no cabeçalho', async () => {
  const calls = stubFetch(() => jsonRes({ favorited: true }, 201))

  await favoriteService.addFavorite(42, 'tok')

  assert.equal(calls[0].url, '/api/favorites')
  assert.equal(calls[0].options.method, 'POST')
  assert.deepEqual(calls[0].body, { advertisement_id: 42 })
  assert.equal(authorization(calls[0]), 'Bearer tok')
})

test('desfavoritar usa o id do anúncio na URL', async () => {
  const calls = stubFetch(() => jsonRes({ favorited: false }))

  await favoriteService.removeFavorite(42, 'tok')

  assert.equal(calls[0].url, '/api/favorites/42')
  assert.equal(calls[0].options.method, 'DELETE')
  assert.equal(authorization(calls[0]), 'Bearer tok')
})

test('a recusa da API vira erro, e não um sucesso silencioso', async () => {
  stubFetch(() => jsonRes({ message: 'Unauthenticated.' }, 401))

  await assert.rejects(() => favoriteService.addFavorite(42, 'tok'), { status: 401 })
})
