import test from 'node:test'
import assert from 'node:assert/strict'

import {
  EMPTY_FILTERS,
  filterKindFor,
  filtersFromParams,
  hasActiveFilters,
  paramsFromFilters,
  priceRangesFor,
  toApiQuery,
} from '../src/utils/adFilters.js'

const params = (search) => new URLSearchParams(search)

// ─────────────── leitura da URL ───────────────

test('os filtros são lidos da barra de endereço', () => {
  const filters = filtersFromParams(params('q=pinheiros&rooms=3&price=300000-600000'))

  assert.equal(filters.q, 'pinheiros')
  assert.equal(filters.rooms, '3')
  assert.equal(filters.price, '300000-600000')
})

test('o que não está na URL volta vazio, e não indefinido', () => {
  assert.deepEqual(filtersFromParams(params('')), EMPTY_FILTERS)
})

// ─────────────── escrita na URL ───────────────

test('filtro não escolhido não entra na URL', () => {
  const written = paramsFromFilters({ ...EMPTY_FILTERS, q: 'casa' })

  assert.deepEqual(written, { q: 'casa' })
})

test('espaço em branco não conta como filtro', () => {
  assert.deepEqual(paramsFromFilters({ ...EMPTY_FILTERS, q: '   ' }), {})
  assert.equal(hasActiveFilters({ ...EMPTY_FILTERS, q: '   ' }), false)
})

test('hasActiveFilters distingue a vitrine filtrada da vitrine inteira', () => {
  assert.equal(hasActiveFilters(EMPTY_FILTERS), false)
  assert.equal(hasActiveFilters({ ...EMPTY_FILTERS, rooms: '2' }), true)
})

test('ida e volta pela URL preserva os filtros', () => {
  const original = { ...EMPTY_FILTERS, q: 'casa', property_type: 'House', price: '-300000' }
  const roundTrip = filtersFromParams(params(new URLSearchParams(paramsFromFilters(original))))

  assert.deepEqual(roundTrip, original)
})

// ─────────────── tradução para a API ───────────────

test('a página decide type e business_type, não os filtros', () => {
  const query = toApiQuery(EMPTY_FILTERS, { type: 'Property', businessType: 'Rent' })

  assert.deepEqual(query, { type: 'Property', business_type: 'Rent' })
})

/**
 * A faixa viaja como um parâmetro só na URL e é aberta em dois para a API, que
 * é como o backend a espera.
 */
test('a faixa de preço vira mínimo e máximo', () => {
  const query = toApiQuery({ ...EMPTY_FILTERS, price: '300000-600000' })

  assert.equal(query.min_price, '300000')
  assert.equal(query.max_price, '600000')
})

/**
 * "Acima de R$ 1 mi" é um piso sem teto: mandar `max_price` vazio faria a API
 * recusar a busca inteira.
 */
test('faixa aberta manda só a ponta que existe', () => {
  const withoutCeiling = toApiQuery({ ...EMPTY_FILTERS, price: '1000000-' })
  assert.deepEqual(withoutCeiling, { min_price: '1000000' })

  const withoutFloor = toApiQuery({ ...EMPTY_FILTERS, price: '-300000' })
  assert.deepEqual(withoutFloor, { max_price: '300000' })
})

test('filtro vazio não vira parâmetro', () => {
  assert.deepEqual(toApiQuery(EMPTY_FILTERS), {})
})

test('o termo de busca vai sem os espaços das pontas', () => {
  assert.equal(toApiQuery({ ...EMPTY_FILTERS, q: '  pinheiros  ' }).q, 'pinheiros')
})

// ─────────────── conjunto de filtros por aba ───────────────

test('cada aba usa a sua escala de preço', () => {
  assert.equal(filterKindFor({ type: 'Property', businessType: 'Sale' }), 'sale')
  assert.equal(filterKindFor({ type: 'Property', businessType: 'Rent' }), 'rent')
  assert.equal(filterKindFor({ type: 'Service' }), 'service')
})

/**
 * Venda e aluguel vivem em ordens de grandeza diferentes; uma faixa única faria
 * "até R$ 300 mil" aparecer na aba de faxina.
 */
test('as faixas de venda, aluguel e serviço são distintas', () => {
  const sale = priceRangesFor('sale').map((range) => range.value)
  const rent = priceRangesFor('rent').map((range) => range.value)
  const service = priceRangesFor('service').map((range) => range.value)

  assert.notDeepEqual(sale, rent)
  assert.notDeepEqual(rent, service)
})

test('toda faixa oferecida é traduzível para a API', () => {
  for (const kind of ['sale', 'rent', 'service']) {
    for (const { value } of priceRangesFor(kind)) {
      const query = toApiQuery({ ...EMPTY_FILTERS, price: value })
      const bounds = Object.keys(query)

      assert.ok(bounds.length > 0, `faixa ${value} de ${kind} não virou filtro`)
      assert.ok(bounds.every((key) => key === 'min_price' || key === 'max_price'))
    }
  }
})
