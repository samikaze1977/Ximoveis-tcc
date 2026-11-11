import test from 'node:test'
import assert from 'node:assert/strict'

import { googleMapsPanoUrl, streetViewAvailability } from '../src/utils/streetView.js'

test('sem coordenadas não há o que mostrar', () => {
  assert.equal(streetViewAvailability({ latitude: null, longitude: null }), 'sem-coordenadas')
  assert.equal(streetViewAvailability({ latitude: -23.5, longitude: undefined }), 'sem-coordenadas')
})

test('coordenada que não é número ou cai fora do globo conta como ausente', () => {
  assert.equal(streetViewAvailability({ latitude: 'abc', longitude: -46.6, locationPrecision: 'rua' }), 'sem-coordenadas')
  assert.equal(streetViewAvailability({ latitude: 95, longitude: -46.6, locationPrecision: 'rua' }), 'sem-coordenadas')
  assert.equal(streetViewAvailability({ latitude: -23.5, longitude: 200, locationPrecision: 'rua' }), 'sem-coordenadas')
})

test('CEP e cidade são aproximados demais para o Street View', () => {
  assert.equal(streetViewAvailability({ latitude: -23.5, longitude: -46.6, locationPrecision: 'cep' }), 'aproximada')
  assert.equal(streetViewAvailability({ latitude: -23.5, longitude: -46.6, locationPrecision: 'cidade' }), 'aproximada')
})

test('endereço e rua mostram o Street View', () => {
  assert.equal(streetViewAvailability({ latitude: -23.5, longitude: -46.6, locationPrecision: 'endereco' }), 'disponivel')
  assert.equal(streetViewAvailability({ latitude: -23.5, longitude: -46.6, locationPrecision: 'rua' }), 'disponivel')
  // latitude 0 é uma coordenada válida, não ausência
  assert.equal(streetViewAvailability({ latitude: 0, longitude: 0, locationPrecision: 'rua' }), 'disponivel')
})

test('o link abre o Street View do Google Maps no ponto do imóvel', () => {
  assert.equal(
    googleMapsPanoUrl(-23.5614961, -46.6559677),
    'https://www.google.com/maps/@?api=1&map_action=pano&viewpoint=-23.5614961,-46.6559677',
  )
})
