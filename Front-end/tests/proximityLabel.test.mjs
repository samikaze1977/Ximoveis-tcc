import test from 'node:test'
import assert from 'node:assert/strict'

import { proximityLabels, unsupportedText } from '../src/utils/proximityLabel.js'

const proximity = [
  { label: 'academia', radius: 10000, sources: { 10: 'map', 12: 'map' } },
  { label: 'praia', radius: 1000, sources: { 10: 'map', 12: 'description' } },
]

test('uma legenda por critério, dizendo se foi confirmado no mapa ou pelo anunciante', () => {
  assert.deepEqual(proximityLabels(proximity, 10), [
    'Perto de academia (até 10 km) · confirmado no mapa',
    'Perto de praia (até 1 km) · confirmado no mapa',
  ])
  assert.deepEqual(proximityLabels(proximity, 12), [
    'Perto de academia (até 10 km) · confirmado no mapa',
    'Perto de praia (até 1 km) · segundo o anunciante',
  ])
})

test('raio abaixo de 1 km aparece em metros', () => {
  assert.deepEqual(proximityLabels([{ label: 'escola', radius: 300, sources: { 5: 'map' } }], 5), [
    'Perto de escola (até 300 m) · confirmado no mapa',
  ])
})

test('sem proximidade, ou anúncio fora das fontes, não há legenda', () => {
  assert.deepEqual(proximityLabels(null, 10), [])
  assert.deepEqual(proximityLabels([], 10), [])
  assert.deepEqual(proximityLabels(proximity, 99), [])
})

/** O PHP serializa um array associativo vazio como lista. */
test('fontes vazias vindas como lista não quebram', () => {
  assert.deepEqual(proximityLabels([{ label: 'escola', radius: 1000, sources: [] }], 0), [])
})

test('ainda entende o formato antigo, com um critério só', () => {
  assert.deepEqual(proximityLabels({ label: 'praia', radius: 1000, sources: { 3: 'map' } }, 3), [
    'Perto de praia (até 1 km) · confirmado no mapa',
  ])
})

test('critério não aplicado é dito com todas as letras', () => {
  assert.equal(unsupportedText('vista para o mar'), 'Não considerado na busca: vista para o mar')
})
