import test from 'node:test'
import assert from 'node:assert/strict'

import {
  BRAZIL_BOUNDS,
  createSummaryCache,
  isSameSpot,
  isValidCoordinate,
  validMapPoints,
} from '../src/utils/mapPoints.js'

test('o enquadramento inicial cobre o Brasil inteiro', () => {
  // Oiapoque (AP), Chuí (RS), Ponta do Seixas (PB) e a divisa do Acre com o Peru
  assert.ok(BRAZIL_BOUNDS.north >= 5.27)
  assert.ok(BRAZIL_BOUNDS.south <= -33.75)
  assert.ok(BRAZIL_BOUNDS.east >= -34.8)
  assert.ok(BRAZIL_BOUNDS.west <= -73.98)
})

test('pontos idênticos são o "mesmo lugar"; um só ponto não é lista', () => {
  assert.equal(isSameSpot([{ lat: -23.562, lng: -46.656 }, { lat: -23.562, lng: -46.656 }]), true)
  assert.equal(isSameSpot([{ lat: -23.562, lng: -46.656 }, { lat: -23.563, lng: -46.656 }]), false)
  assert.equal(isSameSpot([{ lat: -23.562, lng: -46.656 }]), false)
})

test('o cache só busca os ids que ainda não conhece', async () => {
  const calls = []
  const getSummaries = createSummaryCache(async (ids) => {
    calls.push(ids)
    return ids.map((id) => ({ id, title: `Imóvel ${id}` }))
  })

  assert.deepEqual((await getSummaries([1, 2])).map((s) => s.id), [1, 2])
  assert.deepEqual((await getSummaries([2, 3])).map((s) => s.id), [2, 3])
  assert.deepEqual(await getSummaries([1]), [{ id: 1, title: 'Imóvel 1' }])

  assert.deepEqual(calls, [[1, 2], [3]])
})

test('anúncio que saiu do ar não é pedido de novo', async () => {
  let calls = 0
  const getSummaries = createSummaryCache(async () => {
    calls++
    return []
  })

  assert.deepEqual(await getSummaries([9]), [])
  assert.deepEqual(await getSummaries([9]), [])
  assert.equal(calls, 1)
})

test('dois pedidos do mesmo id em voo viram uma só requisição', async () => {
  let calls = 0
  let release
  const gate = new Promise((resolve) => {
    release = resolve
  })
  const getSummaries = createSummaryCache(async (ids) => {
    calls++
    await gate
    return ids.map((id) => ({ id }))
  })

  const first = getSummaries([7])
  const second = getSummaries([7])
  release()

  assert.deepEqual(await first, [{ id: 7 }])
  assert.deepEqual(await second, [{ id: 7 }])
  assert.equal(calls, 1)
})

test('pedido que falha não fica no cache: a próxima tentativa busca de novo', async () => {
  let calls = 0
  const getSummaries = createSummaryCache(async (ids) => {
    calls++
    if (calls === 1) throw new Error('rede')
    return ids.map((id) => ({ id }))
  })

  await assert.rejects(getSummaries([3, 4]), /rede/)
  assert.deepEqual((await getSummaries([3, 4])).map((s) => s.id), [3, 4])
  assert.equal(calls, 2)
})

test('coordenadas inválidas não passam: nulas, texto, fora do globo', () => {
  assert.equal(isValidCoordinate(-23.5, -46.6), true)
  assert.equal(isValidCoordinate('-23.5', '-46.6'), true)
  assert.equal(isValidCoordinate(0, -50), true) // Equador não é erro
  assert.equal(isValidCoordinate(null, -46.6), false)
  assert.equal(isValidCoordinate(-23.5, undefined), false)
  assert.equal(isValidCoordinate('', ''), false)
  assert.equal(isValidCoordinate('abc', 10), false)
  assert.equal(isValidCoordinate(91, 10), false)
  assert.equal(isValidCoordinate(10, -181), false)
})

test('validMapPoints descarta coordenada inválida e (0, 0), e mantém o resto na ordem', () => {
  const good = { id: 1, lat: -23.5, lng: -46.6 }
  const equator = { id: 2, lat: 0, lng: -50.1 }
  const points = [
    good,
    { id: 3, lat: 0, lng: 0 },
    { id: 4, lat: null, lng: -46.6 },
    { id: 5, lat: 95, lng: 10 },
    equator,
  ]

  assert.deepEqual(validMapPoints(points), [good, equator])
})

test('listas grandes são pedidas em lotes de 50', async () => {
  const sizes = []
  const getSummaries = createSummaryCache(async (ids) => {
    sizes.push(ids.length)
    return ids.map((id) => ({ id }))
  })

  const ids = Array.from({ length: 120 }, (_, index) => index + 1)

  assert.equal((await getSummaries(ids)).length, 120)
  assert.deepEqual(sizes, [50, 50, 20])
})
