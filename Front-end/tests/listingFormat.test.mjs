import test from 'node:test'
import assert from 'node:assert/strict'

import {
  formatCurrency,
  formatPrice,
  formatServicePrice,
  toCardProps,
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
