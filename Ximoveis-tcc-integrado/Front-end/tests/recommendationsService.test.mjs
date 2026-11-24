import test from 'node:test'
import assert from 'node:assert/strict'

import { fetchRecommendations } from '../src/services/advertisementService.js'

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

test('as recomendações pedem o endpoint do anúncio e devolvem as duas listas', async () => {
  const calls = stubFetch(() => jsonRes({ properties: [{ id: 2 }], services: [] }))

  const result = await fetchRecommendations(7)

  assert.equal(calls[0].url, '/api/advertisements/7/recommendations')
  assert.deepEqual(result, { properties: [{ id: 2 }], services: [] })
})

test('o token das recomendações é opcional', async () => {
  const calls = stubFetch(() => jsonRes({ properties: [], services: [] }))

  await fetchRecommendations(7, 'tok')
  await fetchRecommendations(7)

  assert.equal(calls[0].options.headers.Authorization, 'Bearer tok')
  assert.equal(calls[1].options.headers.Authorization, undefined)
})
