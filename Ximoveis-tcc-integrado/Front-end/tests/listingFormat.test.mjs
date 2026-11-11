import test from 'node:test'
import assert from 'node:assert/strict'

import {
  formatCurrency,
  formatPrice,
  formatServicePrice,
  toCardProps,
  toDetailProps,
  appendUniqueById,
} from '../src/utils/listingFormat.js'

// O separador de milhar do pt-BR é U+00A0 em alguns runtimes; comparar só os
// dígitos evita um teste que quebra por causa do espaço.
const digits = (value) => value.replace(/\D/g, '')

test('formatCurrency formata em reais sem centavos', () => {
  assert.match(formatCurrency(850000), /^R\$/)
  assert.equal(digits(formatCurrency(850000)), '850000')
})

test('formatCurrency devolve vazio para valor ausente ou inválido', () => {
  assert.equal(formatCurrency(null), '')
  assert.equal(formatCurrency(undefined), '')
  assert.equal(formatCurrency('850000'), '')
  assert.equal(formatCurrency(Number.NaN), '')
  assert.equal(formatCurrency(Infinity), '')
})

test('venda mostra o valor cheio, sem sufixo', () => {
  const price = formatPrice(850000, 'Sale')
  assert.equal(digits(price), '850000')
  assert.doesNotMatch(price, /mês|diária/)
})

test('aluguel deixa claro que o valor é mensal', () => {
  assert.match(formatPrice(3200, 'Rent'), /\/mês$/)
})

test('temporada deixa claro que o valor é por diária', () => {
  assert.match(formatPrice(450, 'Season'), /\/diária$/)
})

test('formatServicePrice anexa a unidade quando existe', () => {
  assert.match(formatServicePrice(120, 'por hora'), /por hora$/)
  assert.doesNotMatch(formatServicePrice(120, null), /por/)
})

test('toCardProps converte um anúncio de imóvel', () => {
  const card = toCardProps({
    id: 7,
    kind: 'property',
    title: 'Casa 3 quartos — Moema',
    image: 'https://exemplo/foto.jpg',
    location: 'São Paulo, SP',
    business_type: 'Rent',
    price: 3200,
    bedrooms: 3,
    bathrooms: 2,
    area: 95,
  })

  assert.equal(card.id, 7)
  assert.equal(card.kind, 'property')
  assert.equal(card.type, 'aluguel')
  assert.match(card.price, /\/mês$/)
  assert.equal(card.bedrooms, 3)
  assert.equal(card.category, null)
})

test('toCardProps converte um anúncio de serviço', () => {
  const card = toCardProps({
    id: 12,
    kind: 'service',
    title: 'Limpeza pós-obra',
    image: 'https://exemplo/foto.jpg',
    location: 'Curitiba, PR',
    category: 'Limpeza',
    price: 250,
    price_unit: 'por diária',
  })

  assert.equal(card.kind, 'service')
  assert.equal(card.category, 'Limpeza')
  assert.equal(card.type, null, 'serviço não tem venda/aluguel')
  assert.equal(card.bedrooms, null)
  assert.match(card.price, /por diária$/)
})

test('toCardProps tolera campos ausentes sem quebrar o card', () => {
  const card = toCardProps({ id: 1, kind: 'property' })

  assert.equal(card.location, '')
  assert.equal(card.type, null)
  assert.equal(card.price, '')
})

// ─────────────── estado do coração ───────────────

/**
 * `is_favorited` sai da API por anúncio e é o que pinta o coração no primeiro
 * render, antes de a lista de favoritos da conta chegar.
 */
test('o card carrega o estado de favorito informado pela API', () => {
  const card = toCardProps({ id: 7, kind: 'property', is_favorited: true })
  assert.equal(card.isFavorited, true)
})

test('anúncio sem o campo de favorito nasce com o coração vazio', () => {
  assert.equal(toCardProps({ id: 7, kind: 'property' }).isFavorited, false)
  assert.equal(toCardProps({ id: 7, kind: 'property', is_favorited: false }).isFavorited, false)
})

test('a página de detalhe carrega o mesmo estado de favorito', () => {
  assert.equal(toDetailProps({ id: 7, kind: 'property', is_favorited: true }).isFavorited, true)
  assert.equal(toDetailProps({ id: 7, kind: 'property' }).isFavorited, false)
})

// ─────────────── carregar mais ───────────────

test('a página seguinte entra depois da atual, na ordem', () => {
  const merged = appendUniqueById([{ id: 3 }, { id: 2 }], [{ id: 1 }, { id: 0 }])

  assert.deepEqual(merged.map((item) => item.id), [3, 2, 1, 0])
})

/**
 * Um anúncio novo publicado entre dois cliques empurra a paginação, e o último
 * item da página anterior volta no começo da seguinte: ele não pode repetir.
 */
test('anúncio que reaparece na página seguinte não é repetido', () => {
  const merged = appendUniqueById([{ id: 9 }, { id: 8 }], [{ id: 8 }, { id: 7 }])

  assert.deepEqual(merged.map((item) => item.id), [9, 8, 7])
})

test('a lista atual não é alterada no lugar', () => {
  const current = [{ id: 1 }]
  appendUniqueById(current, [{ id: 2 }])

  assert.deepEqual(current, [{ id: 1 }])
})

// ─────────────── "Fazer orçamento" ───────────────

test('orçamento aparece como "Sob orçamento", com ou sem valor', () => {
  assert.equal(formatServicePrice(null, 'Fazer orçamento'), 'Sob orçamento')
  assert.equal(formatServicePrice(90, 'Fazer orçamento'), 'Sob orçamento')
})

test('o card de um serviço de orçamento não fica sem preço', () => {
  const card = toCardProps({ id: 1, kind: 'service', price: null, price_unit: 'Fazer orçamento' })

  assert.equal(card.price, 'Sob orçamento')
})

test('o detalhe leva o ponto no mapa e a precisão para o Street View', () => {
  const detail = toDetailProps({
    id: 17, kind: 'property', latitude: -23.5614961, longitude: -46.6559677, location_precision: 'endereco',
  })

  assert.equal(detail.latitude, -23.5614961)
  assert.equal(detail.longitude, -46.6559677)
  assert.equal(detail.locationPrecision, 'endereco')

  // anúncio sem geocodificação: nulos, e não undefined
  const withoutPoint = toDetailProps({ id: 18, kind: 'property' })
  assert.equal(withoutPoint.latitude, null)
  assert.equal(withoutPoint.locationPrecision, null)
})

test('o detalhe leva o modelo 3D (url e tamanho) para o card "Tour 3D"', () => {
  const detail = toDetailProps({ id: 5, kind: 'property', model_3d: '/storage/models/casa.glb', model_3d_size: 2048 })

  assert.equal(detail.model3dUrl, '/storage/models/casa.glb')
  assert.equal(detail.model3dSize, 2048)

  // sem modelo, nada de 3D na página
  assert.equal(toDetailProps({ id: 6, kind: 'property' }).model3dUrl, null)
})
