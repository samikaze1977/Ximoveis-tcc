import test from 'node:test'
import assert from 'node:assert/strict'

import { proximityLabel } from '../src/utils/proximityLabel.js'

const proximity = { label: 'praia', radius: 1000, sources: { 10: 'map', 12: 'description' } }

test('diz se a proximidade foi confirmada no mapa ou declarada pelo anunciante', () => {
  assert.equal(proximityLabel(proximity, 10), 'Perto de praia (até 1 km) · confirmado no mapa')
  assert.equal(proximityLabel(proximity, 12), 'Perto de praia (até 1 km) · segundo o anunciante')
})

test('raio abaixo de 1 km aparece em metros', () => {
  assert.equal(
    proximityLabel({ ...proximity, radius: 500 }, 10),
    'Perto de praia (até 500 m) · confirmado no mapa',
  )
})

test('sem proximidade, ou anúncio fora do mapa de fontes, não há legenda', () => {
  assert.equal(proximityLabel(null, 10), null)
  assert.equal(proximityLabel(proximity, 99), null)
})

/** O PHP serializa um array associativo vazio como lista. */
test('fontes vazias vindas como lista não quebram', () => {
  assert.equal(proximityLabel({ label: 'escola', radius: 1000, sources: [] }, 0), null)
})
