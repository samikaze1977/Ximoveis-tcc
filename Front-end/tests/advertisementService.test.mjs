import test from 'node:test'
import assert from 'node:assert/strict'

import { fetchAdvertisements } from '../src/services/advertisementService.js'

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

const queryOf = (url) => Object.fromEntries(new URL(url, 'http://x').searchParams)

test('a vitrine sem filtro vai sem query string', async () => {
  const calls = stubFetch(() => jsonRes({ data: [] }))

  await fetchAdvertisements()

  assert.equal(calls[0].url, '/api/advertisements')
})

/** Filtro não escolhido não vira parâmetro: a API recusaria o valor vazio. */
test('parâmetros vazios ficam de fora', async () => {
  const calls = stubFetch(() => jsonRes({ data: [] }))

  await fetchAdvertisements({ type: 'Property', q: '', rooms: null, category: undefined })

  assert.deepEqual(queryOf(calls[0].url), { type: 'Property' })
})

/** O "carregar mais" pede a página seguinte mantendo os filtros da busca. */
test('a página seguinte vai junto dos filtros', async () => {
  const calls = stubFetch(() => jsonRes({ data: [] }))

  await fetchAdvertisements({ type: 'Property', business_type: 'Sale', q: 'casa', page: 2 })

  assert.deepEqual(queryOf(calls[0].url), {
    type: 'Property',
    business_type: 'Sale',
    q: 'casa',
    page: '2',
  })
})

/** O token é opcional e só serve para a API dizer o que a conta já favoritou. */
test('o token vai quando existe e fica de fora quando não', async () => {
  const calls = stubFetch(() => jsonRes({ data: [] }))

  await fetchAdvertisements({}, 'tok')
  await fetchAdvertisements({})

  assert.equal(calls[0].options.headers.Authorization, 'Bearer tok')
  assert.equal(calls[1].options.headers.Authorization, undefined)
})
