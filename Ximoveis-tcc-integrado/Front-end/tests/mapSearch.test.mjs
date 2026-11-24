import test from 'node:test'
import assert from 'node:assert/strict'

import {
  aiPage,
  appendUnique,
  boundsOf,
  isRecommendation,
  listingPage,
  mapUrlFor,
  matchPoints,
  normalQuery,
  pinPriceLabel,
  searchFromParams,
  searchKey,
} from '../src/utils/mapSearch.js'

const params = (obj) => new URLSearchParams(obj)

test('a URL do mapa leva a aba e só os filtros preenchidos', () => {
  assert.equal(mapUrlFor({ tab: 'alugar', filters: { q: ' Valinhos ', rooms: '2', price: '' } }), '/mapa?tab=alugar&q=Valinhos&rooms=2')
  assert.equal(mapUrlFor({}), '/mapa?tab=comprar')
})

test('a busca com IA vai como ai=texto e ignora a aba e os filtros', () => {
  assert.equal(mapUrlFor({ tab: 'alugar', filters: { rooms: '3' }, ai: '  casa com piscina  ' }), '/mapa?ai=casa+com+piscina')
})

test('a URL vira a busca: normal por padrão, IA com texto de 3+ letras', () => {
  assert.deepEqual(searchFromParams(params({})), {
    mode: 'normal',
    ai: '',
    tab: 'comprar',
    filters: { q: '', property_type: '', rooms: '', price: '', category: '' },
  })

  const aluguel = searchFromParams(params({ tab: 'alugar', q: 'campinas' }))
  assert.equal(aluguel.tab, 'alugar')
  assert.equal(aluguel.filters.q, 'campinas')

  assert.equal(searchFromParams(params({ ai: 'casa com piscina' })).mode, 'ai')
  assert.equal(searchFromParams(params({ ai: 'ab' })).mode, 'normal')
  assert.equal(searchFromParams(params({ tab: 'qualquer' })).tab, 'comprar')
})

test('sem texto e sem filtro a busca é de recomendados', () => {
  assert.equal(isRecommendation(searchFromParams(params({}))), true)
  assert.equal(isRecommendation(searchFromParams(params({ tab: 'alugar' }))), true)
  assert.equal(isRecommendation(searchFromParams(params({ q: 'x' }))), false)
  assert.equal(isRecommendation(searchFromParams(params({ ai: 'casa grande' }))), false)
})

test('a chave da busca muda com a busca e só com ela', () => {
  const a = searchKey(searchFromParams(params({ tab: 'comprar', q: 'x' })))

  assert.equal(a, searchKey(searchFromParams(params({ q: 'x', tab: 'comprar' }))))
  assert.notEqual(a, searchKey(searchFromParams(params({ tab: 'alugar', q: 'x' }))))
  assert.notEqual(a, searchKey(searchFromParams(params({ ai: 'casa grande' }))))
})

test('a consulta da vitrine é de imóveis, com a negociação da aba e 50 por página', () => {
  const sale = normalQuery(searchFromParams(params({ q: 'valinhos', rooms: '2', price: '300000-600000' })))

  assert.deepEqual(sale, {
    type: 'Property',
    business_type: 'Sale',
    q: 'valinhos',
    rooms: '2',
    min_price: '300000',
    max_price: '600000',
    per_page: 50,
  })

  const rent = normalQuery(searchFromParams(params({ tab: 'alugar' })), 3)

  assert.equal(rent.business_type, 'Rent')
  assert.equal(rent.page, 3)
})

test('as respostas da vitrine e da IA viram o mesmo formato', () => {
  assert.deepEqual(listingPage({ data: [{ id: 1 }], meta: { total: 9, last_page: 2 } }), {
    items: [{ id: 1 }],
    total: 9,
    lastPage: 2,
    notes: [],
    unsupported: [],
  })

  assert.deepEqual(aiPage({ advertisements: [{ id: 5 }], total: 3, last_page: 1, notes: ['aviso'], unsupported_criteria: ['heliponto'] }), {
    items: [{ id: 5 }],
    total: 3,
    lastPage: 1,
    notes: ['aviso'],
    unsupported: ['heliponto'],
  })

  assert.deepEqual(aiPage(undefined).items, [])
})

test('juntar páginas não repete anúncio', () => {
  assert.deepEqual(appendUnique([{ id: 1 }, { id: 2 }], [{ id: 2 }, { id: 3 }]).map((item) => item.id), [1, 2, 3])
})

test('o preço do pino é curto e legível', () => {
  assert.equal(pinPriceLabel(410000), 'R$ 410 mil')
  assert.equal(pinPriceLabel(2150000), 'R$ 2,15 mi')
  assert.equal(pinPriceLabel(2500000), 'R$ 2,5 mi')
  assert.equal(pinPriceLabel(3000000), 'R$ 3 mi')
  assert.equal(pinPriceLabel(3500), 'R$ 3.500')
  assert.equal(pinPriceLabel(0), '')
  assert.equal(pinPriceLabel(null), '')
})

test('os resultados se dividem em quem tem pino e quem não tem', () => {
  const points = new Map([[1, { id: 1, lat: -22.9, lng: -47 }]])
  const { located, unlocated } = matchPoints([{ id: 1 }, { id: 2 }], points)

  assert.deepEqual(located.map((entry) => entry.item.id), [1])
  assert.deepEqual(unlocated.map((item) => item.id), [2])
})

test('o retângulo da região contém todos os pontos', () => {
  assert.equal(boundsOf([]), null)
  assert.deepEqual(boundsOf([{ lat: -22.9, lng: -47 }, { lat: -23.5, lng: -46.6 }]), {
    north: -22.9,
    south: -23.5,
    east: -46.6,
    west: -47,
  })
})

test('a área do mapa entra na busca normal, arredondada, e muda a chave da lista', async () => {
  const { areaKey, insideArea, normalQuery: query } = await import('../src/utils/mapSearch.js')
  const area = { north: -22.912345678, south: -23.01, east: -46.9, west: -47.1 }
  const search = { mode: 'normal', ai: '', tab: 'comprar', filters: { q: '', property_type: '', rooms: '', price: '' } }

  assert.deepEqual(
    { north: query(search, 1, area).north, west: query(search, 1, area).west },
    { north: -22.91235, west: -47.1 },
  )
  assert.equal(query(search, 1).north, undefined)
  assert.equal(areaKey(null), '')
  assert.notEqual(areaKey(area), areaKey({ ...area, north: -22.5 }))

  assert.equal(insideArea({ lat: -22.95, lng: -47 }, area), true)
  assert.equal(insideArea({ lat: -23.5, lng: -46.6 }, area), false)
  assert.equal(insideArea(null, area), false)
  assert.equal(insideArea(null, null), true)
})
