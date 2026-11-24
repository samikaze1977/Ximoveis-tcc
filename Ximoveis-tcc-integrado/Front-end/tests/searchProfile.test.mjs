import test from 'node:test'
import assert from 'node:assert/strict'

import {
  HISTORY_MAX,
  addEvent,
  approximate,
  buildProfile,
  cityOf,
  distanceKm,
  normalizePlace,
  rankRecommendations,
  suggestSearches,
} from '../src/utils/searchProfile.js'

const NOW = Date.UTC(2026, 10, 23)
const DAY = 86_400_000

const ad = (id, location, property_type, price, bedrooms = 2) => ({ id, location, property_type, price, bedrooms })

test('normalizePlace ignora acento e caixa; cityOf tira a UF', () => {
  assert.equal(normalizePlace('  São Paulo '), 'sao paulo')
  assert.equal(cityOf('Valinhos, SP'), 'Valinhos')
})

test('addEvent põe o mais novo primeiro, não repete o último e respeita o teto', () => {
  let history = addEvent([], { kind: 'search', q: 'Valinhos' }, NOW)
  history = addEvent(history, { kind: 'search', q: 'Valinhos' }, NOW + 1)
  assert.equal(history.length, 1)
  assert.equal(history[0].at, NOW + 1)

  for (let i = 0; i < HISTORY_MAX + 5; i += 1) history = addEvent(history, { kind: 'search', q: `c${i}` }, NOW)
  assert.equal(history.length, HISTORY_MAX)
  assert.equal(history[0].q, `c${HISTORY_MAX + 4}`)
})

test('buildProfile dá mais peso ao recente e ao anúncio aberto', () => {
  const profile = buildProfile(
    [
      { kind: 'search', q: 'Campinas', at: NOW - 60 * DAY },
      { kind: 'view', city: 'Valinhos', property_type: 'House', price: 800000, at: NOW },
    ],
    NOW,
  )

  assert.ok(profile.places.get('valinhos') > profile.places.get('campinas'))
  assert.equal(profile.types.get('House'), 1.5)
})

test('sem histórico nem localização os recomendados ficam na ordem original', () => {
  const items = [ad(1, 'Campinas, SP', 'Apartment', 500000), ad(2, 'Valinhos, SP', 'House', 900000)]

  assert.deepEqual(rankRecommendations(items, buildProfile([], NOW)), items)
})

test('o histórico traz para cima os imóveis da cidade e do tipo de interesse', () => {
  const items = [ad(1, 'Campinas, SP', 'Apartment', 500000), ad(2, 'Valinhos, SP', 'House', 900000), ad(3, 'Valinhos, SP', 'Apartment', 400000)]
  const profile = buildProfile([{ kind: 'search', q: 'valinhos', property_type: 'House', at: NOW }], NOW)

  assert.deepEqual(rankRecommendations(items, profile).map((item) => item.id), [2, 3, 1])
})

test('com a localização, o imóvel mais perto da pessoa sobe', () => {
  const items = [ad(1, 'São Paulo, SP', 'House', 500000), ad(2, 'Campinas, SP', 'House', 500000)]
  const pointsById = new Map([
    [1, { lat: -23.55, lng: -46.63 }],
    [2, { lat: -22.9, lng: -47.06 }],
  ])

  const ranked = rankRecommendations(items, buildProfile([], NOW), { origin: { lat: -22.91, lng: -47.05 }, pointsById })

  assert.deepEqual(ranked.map((item) => item.id), [2, 1])
})

test('suggestSearches só sugere o que existe e põe a última busca primeiro', () => {
  const items = [
    ad(1, 'Valinhos, SP', 'House', 900000),
    ad(2, 'Valinhos, SP', 'House', 800000),
    ad(3, 'Campinas, SP', 'Apartment', 400000),
  ]
  const history = [{ kind: 'search', q: 'Vinhedo', tab: 'comprar', at: NOW }]

  const suggestions = suggestSearches(items, buildProfile(history, NOW), { tab: 'comprar', history })

  assert.equal(suggestions[0].label, 'Continuar: Vinhedo')
  assert.equal(suggestions[1].label, 'Casas à venda em Valinhos')
  assert.deepEqual(suggestions[1].filters, { q: 'Valinhos', property_type: 'House', rooms: '', price: '' })
  assert.ok(suggestions.some((item) => item.label === 'Apartamentos à venda em Campinas'))
  assert.ok(suggestions.some((item) => item.kind === 'ai' && item.text === 'Casa com piscina em Valinhos'))
  assert.ok(!suggestions.some((item) => item.label.includes('São Paulo')))
})

test('no aluguel as sugestões dizem "para alugar"', () => {
  const suggestions = suggestSearches([ad(1, 'Campinas, SP', 'Apartment', 3000)], buildProfile([], NOW), { tab: 'alugar' })

  assert.equal(suggestions[0].label, 'Apartamentos para alugar em Campinas')
  assert.equal(suggestions[0].tab, 'alugar')
})

test('approximate arredonda para ~1 km e distanceKm mede em km', () => {
  assert.deepEqual(approximate({ lat: -22.91234, lng: -47.05678 }), { lat: -22.91, lng: -47.06 })
  assert.ok(Math.abs(distanceKm({ lat: -22.9, lng: -47.06 }, { lat: -23.55, lng: -46.63 }) - 84) < 5)
})
