import test from 'node:test'
import assert from 'node:assert/strict'

import { SERVICE_QUOTE, emptyAdForm } from '../src/utils/adForm.js'
import {
  firstIncompleteStep,
  firstStepWithError,
  stepOfField,
  stepsFor,
  validateAllSteps,
  validateStep,
} from '../src/utils/adSteps.js'

const ids = (adType) => stepsFor(adType).map((step) => step.id)

/** Um imóvel com tudo o que as etapas exigem. */
function completeProperty(overrides = {}) {
  return {
    ...emptyAdForm('sale'),
    city_uf: 'SP',
    city_name: 'São Paulo',
    neighborhood: 'Vila Mariana',
    area: '120',
    rooms: '3',
    bathrooms: '2',
    parking: '1',
    price: '850000',
    title: 'Casa na Vila Mariana',
    ...overrides,
  }
}

function completeService(overrides = {}) {
  return {
    ...emptyAdForm('service'),
    city_uf: 'SP',
    city_name: 'São Paulo',
    price: '90',
    title: 'Faxina residencial',
    ...overrides,
  }
}

// ─────────────── as etapas de cada tipo ───────────────

test('imóvel passa por endereço, mapa, dados, valores, fotos e anúncio', () => {
  const expected = ['type', 'location', 'pin', 'details', 'price', 'media', 'about']

  assert.deepEqual(ids('sale'), expected)
  assert.deepEqual(ids('rent'), expected)
})

test('serviço tem menos etapas e não tem ponto no mapa', () => {
  assert.deepEqual(ids('service'), ['type', 'service', 'media', 'about'])
})

test('toda etapa tem rótulo curto e título', () => {
  for (const adType of ['sale', 'service']) {
    for (const step of stepsFor(adType)) {
      assert.ok(step.label.length > 0 && step.label.length <= 10, step.id)
      assert.ok(step.title.length > 0, step.id)
    }
  }
})

// ─────────────── o que cada etapa exige ───────────────

test('etapas sem obrigatoriedade nunca travam o avanço', () => {
  const blank = emptyAdForm('sale')

  assert.deepEqual(validateStep('type', blank), {})
  assert.deepEqual(validateStep('pin', blank), {})
  assert.deepEqual(validateStep('media', blank), {})
  assert.deepEqual(validateStep('etapa-que-nao-existe', blank), {})
})

test('endereço exige bairro, cidade e UF; rua, número e CEP são opcionais', () => {
  assert.deepEqual(Object.keys(validateStep('location', emptyAdForm('sale'))).sort(), [
    'city_name',
    'city_uf',
    'neighborhood',
  ])
  assert.deepEqual(validateStep('location', completeProperty()), {})
})

test('CEP preenchido pela metade é apontado', () => {
  assert.ok(validateStep('location', completeProperty({ postal_code: '0403' })).postal_code)
  assert.deepEqual(validateStep('location', completeProperty({ postal_code: '04035-000' })), {})
})

test('campo só com espaços conta como vazio', () => {
  assert.ok(validateStep('location', completeProperty({ neighborhood: '   ' })).neighborhood)
  assert.ok(validateStep('about', completeProperty({ title: '  ' })).title)
})

test('dados do imóvel exigem área e os cômodos', () => {
  assert.deepEqual(Object.keys(validateStep('details', emptyAdForm('sale'))).sort(), [
    'area',
    'bathrooms',
    'parking',
    'rooms',
  ])
  assert.deepEqual(validateStep('details', completeProperty()), {})
})

test('zero é resposta válida para cômodos e vagas', () => {
  assert.deepEqual(validateStep('details', completeProperty({ rooms: '0', bathrooms: '0', parking: '0' })), {})
})

test('cômodos fora de 0 a 50 ou quebrados são recusados', () => {
  assert.ok(validateStep('details', completeProperty({ rooms: '51' })).rooms)
  assert.ok(validateStep('details', completeProperty({ bathrooms: '-1' })).bathrooms)
  assert.ok(validateStep('details', completeProperty({ parking: '1.5' })).parking)
})

test('terreno não pede cômodos nem vagas', () => {
  const land = completeProperty({ property_type: 'Land', rooms: '', bathrooms: '', parking: '' })

  assert.deepEqual(validateStep('details', land), {})
})

test('área menor que 1 m² é recusada', () => {
  assert.ok(validateStep('details', completeProperty({ area: '0' })).area)
  assert.ok(validateStep('details', completeProperty({ area: 'abc' })).area)
})

test('valores exigem o preço maior que zero, como na API', () => {
  assert.ok(validateStep('price', completeProperty({ price: '' })).price)
  assert.ok(validateStep('price', completeProperty({ price: '-5' })).price)
  assert.match(validateStep('price', completeProperty({ price: '0' })).price, /maior que zero/)
  assert.deepEqual(validateStep('price', completeProperty({ price: '1' })), {})
})

test('suítes não passam dos quartos', () => {
  assert.match(validateStep('details', completeProperty({ rooms: '2', suites: '3' })).suites, /quartos/)
  assert.equal(validateStep('details', completeProperty({ rooms: '3', suites: '2' })).suites, undefined)
})

test('corretor e imobiliária precisam do CRECI; proprietário não', () => {
  assert.match(validateStep('about', completeProperty({ title: 'Casa', advertiser_type: 'broker', creci: '' })).creci, /CRECI/)
  assert.match(validateStep('about', completeProperty({ title: 'Casa', advertiser_type: 'agency', creci: 'abc' })).creci, /registro/)
  assert.equal(validateStep('about', completeProperty({ title: 'Casa', advertiser_type: 'broker', creci: '123456-F' })).creci, undefined)
  assert.equal(validateStep('about', completeProperty({ title: 'Casa', advertiser_type: 'owner', creci: '' })).creci, undefined)
})

test('a mensagem do preço fala em aluguel quando é aluguel', () => {
  assert.match(validateStep('price', completeProperty({ ad_type: 'rent', price: '' })).price, /aluguel/)
  assert.match(validateStep('price', completeProperty({ price: '' })).price, /preço/)
})

test('serviço exige cidade e valor', () => {
  assert.deepEqual(Object.keys(validateStep('service', emptyAdForm('service'))).sort(), [
    'city_name',
    'city_uf',
    'price',
  ])
  assert.deepEqual(validateStep('service', completeService()), {})
})

test('serviço sob orçamento dispensa o valor', () => {
  assert.deepEqual(validateStep('service', completeService({ price: '', price_unit: SERVICE_QUOTE })), {})
})

test('a última etapa exige o título', () => {
  assert.ok(validateStep('about', emptyAdForm('sale')).title)
  assert.deepEqual(validateStep('about', completeProperty()), {})
})

// ─────────────── conferência geral e salto até o erro ───────────────

test('formulário completo não tem etapa incompleta', () => {
  assert.equal(firstIncompleteStep(completeProperty()), -1)
  assert.equal(firstIncompleteStep(completeService()), -1)
  assert.deepEqual(validateAllSteps(completeProperty()), {})
})

test('a primeira etapa incompleta é a mais antiga, não a última', () => {
  // falta o bairro (etapa 2) e o título (etapa 7)
  const values = completeProperty({ neighborhood: '', title: '' })

  assert.equal(ids('sale')[firstIncompleteStep(values)], 'location')
  assert.deepEqual(Object.keys(validateAllSteps(values)).sort(), ['neighborhood', 'title'])
})

test('formulário de serviço não é cobrado pelos campos de imóvel', () => {
  assert.deepEqual(validateAllSteps(completeService()), {})
})

test('cada campo sabe em que etapa é preenchido', () => {
  assert.equal(stepOfField('neighborhood', 'sale'), 'location')
  assert.equal(stepOfField('latitude', 'sale'), 'pin')
  assert.equal(stepOfField('rooms', 'rent'), 'details')
  assert.equal(stepOfField('price_condominium', 'sale'), 'price')
  assert.equal(stepOfField('model_3d', 'sale'), 'media')
  assert.equal(stepOfField('title', 'sale'), 'about')
})

test('o mesmo campo cai em etapas diferentes conforme o tipo', () => {
  assert.equal(stepOfField('price', 'sale'), 'price')
  assert.equal(stepOfField('price', 'service'), 'service')
  assert.equal(stepOfField('city_name', 'sale'), 'location')
  assert.equal(stepOfField('city_name', 'service'), 'service')
})

test('erro de lista do Laravel ("images.2") leva à etapa da lista', () => {
  assert.equal(stepOfField('images.2', 'sale'), 'media')
  assert.equal(stepOfField('amenities.0', 'sale'), 'details')
})

test('campo desconhecido não pertence a etapa nenhuma', () => {
  assert.equal(stepOfField('campo_inexistente', 'sale'), null)
  // serviço não tem ponto no mapa
  assert.equal(stepOfField('latitude', 'service'), null)
})

test('erro devolvido pela API leva à primeira etapa que tem erro', () => {
  const errors = { title: 'O campo título é obrigatório', 'images.1': 'Cada foto pode ter no máximo 5 MB' }

  assert.equal(ids('sale')[firstStepWithError(errors, 'sale')], 'media')
  assert.equal(ids('service')[firstStepWithError({ price: 'obrigatório' }, 'service')], 'service')
})

test('erro já limpo (undefined) ou de campo desconhecido não desloca a tela', () => {
  assert.equal(firstStepWithError({ title: undefined }, 'sale'), -1)
  assert.equal(firstStepWithError({ campo_inexistente: 'erro' }, 'sale'), -1)
  assert.equal(firstStepWithError({}, 'sale'), -1)
  assert.equal(firstStepWithError(undefined, 'sale'), -1)
})

test('esconder os dois contatos do cadastro exige outro contato', () => {
  const hidden = completeProperty({ title: 'Casa', show_owner_phone: '0', show_owner_email: '0', contacts: [] })

  assert.match(validateStep('about', hidden).contacts, /pelo menos um contato/)
  assert.equal(
    validateStep('about', { ...hidden, contacts: [{ type: 'Whatsapp', name: '', value: '(19) 98765-4321' }] }).contacts,
    undefined,
  )
  assert.equal(validateStep('about', completeProperty({ title: 'Casa', show_owner_phone: '0' })).contacts, undefined)
})
