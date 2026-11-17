import test from 'node:test'
import assert from 'node:assert/strict'

import {
  addressLine,
  addressPayload,
  isSamePoint,
  roundCoordinate,
  toPin,
  zoomForPrecision,
} from '../src/utils/locationPin.js'
import {
  applyChanges,
  buildAdFormData,
  buildAdUpdateFormData,
  emptyAdForm,
  hasPin,
  savedPoint,
  toFormValues,
} from '../src/utils/adForm.js'
import { geocodeAddress } from '../src/services/advertisementService.js'

const address = {
  street: 'Rua Domingos de Morais',
  number: '2187',
  neighborhood: 'Vila Mariana',
  postal_code: '04035-000',
  city_name: 'São Paulo',
  city_uf: 'SP',
}

function entries(formData) {
  const result = {}

  for (const [key, value] of formData.entries()) {
    ;(result[key] ??= []).push(value)
  }

  return result
}

// ─────────────── o ponto do mapa ───────────────

test('quanto mais exato o ponto de partida, mais perto o mapa abre', () => {
  assert.ok(zoomForPrecision('endereco') > zoomForPrecision('rua'))
  assert.ok(zoomForPrecision('rua') > zoomForPrecision('cep'))
  assert.ok(zoomForPrecision('cep') > zoomForPrecision('cidade'))
  // precisão desconhecida: nível de rua
  assert.equal(zoomForPrecision(undefined), zoomForPrecision('rua'))
})

test('a coordenada é arredondada para as 7 casas da coluna do banco', () => {
  assert.equal(roundCoordinate(-23.56134567890123), -23.5613457)
  assert.equal(roundCoordinate('-46.65596770001'), -46.6559677)
})

test('o ponto confirmado vira texto pronto para o formulário', () => {
  assert.deepEqual(toPin(-23.59364121234, -46.63681279876), {
    latitude: '-23.5936412',
    longitude: '-46.6368128',
  })
})

test('ponto fora do Brasil, no oceano ou inválido não vira pino', () => {
  assert.equal(toPin(38.72, -9.14), null) // Lisboa
  assert.equal(toPin(0, 0), null) // "ilha nula"
  assert.equal(toPin(-46.63, -23.59), null) // ordem trocada
  assert.equal(toPin(null, -46.6), null)
  assert.equal(toPin('abc', -46.6), null)
})

test('o centro do mapa é comparado ao ponto confirmado com folga de um metro', () => {
  const confirmed = { lat: -23.5936412, lng: -46.6368127 }

  assert.equal(isSamePoint({ lat: -23.5936412, lng: -46.6368127 }, confirmed), true)
  assert.equal(isSamePoint({ lat: -23.5936419, lng: -46.6368131 }, confirmed), true)
  // ~50 m ao lado
  assert.equal(isSamePoint({ lat: -23.5941, lng: -46.6368127 }, confirmed), false)
  assert.equal(isSamePoint(null, confirmed), false)
  assert.equal(isSamePoint(confirmed, null), false)
})

// ─────────────── o endereço enviado para a prévia ───────────────

test('a prévia recebe só os campos de endereço preenchidos', () => {
  const values = { ...emptyAdForm('sale'), ...address, number: '  ', title: 'não vai', price: '1' }

  assert.deepEqual(addressPayload(values), {
    street: 'Rua Domingos de Morais',
    neighborhood: 'Vila Mariana',
    postal_code: '04035-000',
    city_name: 'São Paulo',
    city_uf: 'SP',
  })
})

test('o complemento não vai para a busca do endereço', () => {
  assert.equal('complement' in addressPayload({ ...address, complement: 'Apto 42' }), false)
})

test('a linha de endereço junta rua, número, bairro e cidade', () => {
  assert.equal(addressLine(address), 'Rua Domingos de Morais, 2187 — Vila Mariana — São Paulo/SP')
  assert.equal(addressLine({ neighborhood: 'Centro', city_name: 'Santos', city_uf: 'SP' }), 'Centro — Santos/SP')
  assert.equal(addressLine({}), '')
})

test('geocodeAddress envia o endereço autenticado para a rota de prévia', async () => {
  const calls = []
  globalThis.fetch = async (url, options) => {
    calls.push({ url, options })
    return {
      ok: true,
      status: 200,
      json: async () => ({ data: { latitude: -23.5936, longitude: -46.6368, precision: 'endereco' } }),
    }
  }

  const response = await geocodeAddress(addressPayload(address), 'tok-123')

  assert.equal(calls[0].url, '/api/location/geocode')
  assert.equal(calls[0].options.method, 'POST')
  assert.equal(calls[0].options.headers.Authorization, 'Bearer tok-123')
  assert.equal(JSON.parse(calls[0].options.body).street, 'Rua Domingos de Morais')
  assert.equal(response.data.precision, 'endereco')
})

// ─────────────── o ponto dentro do formulário ───────────────

test('formulário novo começa sem ponto confirmado', () => {
  assert.equal(hasPin(emptyAdForm('sale')), false)
  assert.equal(hasPin({ latitude: '-23.5', longitude: '' }), false)
  assert.equal(hasPin({ latitude: '-23.5', longitude: '-46.6' }), true)
})

test('mudar o endereço desfaz o ponto confirmado', () => {
  const pinned = { ...emptyAdForm('sale'), ...address, latitude: '-23.59', longitude: '-46.63' }

  for (const field of ['street', 'number', 'neighborhood', 'postal_code', 'city_name', 'city_uf']) {
    const changed = applyChanges(pinned, { [field]: 'outro' })

    assert.equal(hasPin(changed), false, field)
    assert.equal(changed[field], 'outro')
  }
})

test('mudar outro campo, ou reenviar o mesmo endereço, mantém o ponto', () => {
  const pinned = { ...emptyAdForm('sale'), ...address, latitude: '-23.59', longitude: '-46.63' }

  assert.equal(hasPin(applyChanges(pinned, { title: 'Novo título' })), true)
  assert.equal(hasPin(applyChanges(pinned, { complement: 'Apto 42' })), true)
  // o CEP buscado de novo devolve a mesma rua e a mesma cidade
  assert.equal(hasPin(applyChanges(pinned, { street: address.street, city_uf: 'SP' })), true)
})

test('a criação envia o ponto confirmado, e nada quando não há ponto', () => {
  const base = { ...emptyAdForm('sale'), ...address, title: 'Casa', price: '1', area: '50' }

  const pinned = entries(buildAdFormData({ ...base, latitude: '-23.5936412', longitude: '-46.6368127' }))
  assert.deepEqual(pinned.latitude, ['-23.5936412'])
  assert.deepEqual(pinned.longitude, ['-46.6368127'])

  const unpinned = entries(buildAdFormData(base))
  assert.equal('latitude' in unpinned, false)
  assert.equal('longitude' in unpinned, false)
})

test('metade de um ponto nunca é enviada', () => {
  const half = { ...emptyAdForm('sale'), ...address, title: 'Casa', latitude: '-23.59', longitude: '' }

  assert.equal('latitude' in entries(buildAdFormData(half)), false)
})

test('serviço não envia ponto no mapa', () => {
  const service = { ...emptyAdForm('service'), title: 'Faxina', latitude: '-23.59', longitude: '-46.63' }

  assert.equal('latitude' in entries(buildAdFormData(service)), false)
  assert.equal('latitude' in entries(buildAdUpdateFormData(service)), false)
})

test('a edição envia o ponto confirmado ou os dois campos em branco', () => {
  const base = { ...emptyAdForm('sale'), ...address, status: 'Active', title: 'Casa' }

  const pinned = entries(buildAdUpdateFormData({ ...base, latitude: '-23.5936412', longitude: '-46.6368127' }))
  assert.deepEqual(pinned.latitude, ['-23.5936412'])
  assert.deepEqual(pinned.longitude, ['-46.6368127'])

  // em branco a API mantém as coordenadas, ou refaz pelo endereço se ele mudou
  const unpinned = entries(buildAdUpdateFormData(base))
  assert.deepEqual(unpinned.latitude, [''])
  assert.deepEqual(unpinned.longitude, [''])
})

test('na edição só o ponto confirmado pelo dono volta como confirmado', () => {
  const geocoded = { ad_type: 'sale', latitude: -23.5, longitude: -46.6, location_precision: 'rua', location_pinned: false }
  const pinned = { ...geocoded, location_precision: 'endereco', location_pinned: true }

  assert.equal(hasPin(toFormValues(geocoded)), false)
  assert.equal(toFormValues(pinned).latitude, '-23.5')
  assert.equal(toFormValues(pinned).longitude, '-46.6')
})

test('o mapa da edição abre no ponto que o anúncio já tem', () => {
  assert.deepEqual(savedPoint({ latitude: -23.5, longitude: -46.6, location_precision: 'rua' }), {
    latitude: -23.5,
    longitude: -46.6,
    precision: 'rua',
  })
  assert.equal(savedPoint({ latitude: null, longitude: null }), null)
  assert.equal(savedPoint({ latitude: 'abc', longitude: -46.6 }), null)
  assert.equal(savedPoint(undefined), null)
  // serviço não tem coordenadas
  assert.equal(savedPoint({ ad_type: 'service' }), null)
})
