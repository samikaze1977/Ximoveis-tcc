import test from 'node:test'
import assert from 'node:assert/strict'

import {
  MAX_IMAGES,
  SERVICE_QUOTE,
  buildAdFormData,
  buildAdUpdateFormData,
  emptyAdForm,
  fitImages,
  imageLimitNotice,
  imagesError,
  isPropertyType,
  isQuote,
  toFormValues,
} from '../src/utils/adForm.js'

/** Lê o FormData como `{ campo: [valores] }` para facilitar as asserções. */
function entries(formData) {
  const result = {}

  for (const [key, value] of formData.entries()) {
    ;(result[key] ??= []).push(value)
  }

  return result
}

test('isPropertyType separa imóvel de serviço', () => {
  assert.equal(isPropertyType('sale'), true)
  assert.equal(isPropertyType('rent'), true)
  assert.equal(isPropertyType('service'), false)
  assert.equal(isPropertyType(undefined), false)
})

test('anúncio de imóvel envia os campos de imóvel e nenhum de serviço', () => {
  const values = {
    ...emptyAdForm('rent'),
    title: 'Apartamento no centro',
    city_id: 3,
    price: 2500,
    rooms: 2,
    bathrooms: 1,
    parking: 0,
    neighborhood: 'Centro',
  }

  const data = entries(buildAdFormData(values))

  assert.equal(data.ad_type[0], 'rent')
  assert.equal(data.neighborhood[0], 'Centro')
  assert.equal(data.rooms[0], '2')
  // parking = 0 é informação, não ausência: precisa chegar à API.
  assert.equal(data.parking[0], '0')
  assert.equal(data.category, undefined)
  assert.equal(data.price_unit, undefined)
})

test('anúncio de serviço envia os campos de serviço e nenhum de imóvel', () => {
  const values = {
    ...emptyAdForm('service'),
    title: 'Faxina completa',
    city_id: 1,
    price: 90,
    category: 'Limpeza',
    price_unit: 'por hora',
    // Resquício de quando o usuário tinha escolhido "compra" antes de trocar.
    rooms: 3,
    neighborhood: 'Centro',
  }

  const data = entries(buildAdFormData(values))

  assert.equal(data.category[0], 'Limpeza')
  assert.equal(data.price_unit[0], 'por hora')
  assert.equal(data.rooms, undefined)
  assert.equal(data.neighborhood, undefined)
})

test('campos vazios ficam de fora em vez de virarem string vazia', () => {
  const values = { ...emptyAdForm('sale'), title: 'Casa', city_id: 1, price: 100, area: '', floor: '' }

  const data = entries(buildAdFormData(values))

  // '' num campo `nullable|integer` seria recusado pelo backend.
  assert.equal(data.area, undefined)
  assert.equal(data.floor, undefined)
})

test('comodidades vão na notação de array do PHP', () => {
  const values = { ...emptyAdForm('sale'), amenities: ['Pool', 'Gym'] }

  const data = entries(buildAdFormData(values))

  assert.deepEqual(data['amenities[]'], ['Pool', 'Gym'])
})

test('serviço não envia comodidades', () => {
  const values = { ...emptyAdForm('service'), amenities: ['Pool'] }

  assert.equal(entries(buildAdFormData(values))['amenities[]'], undefined)
})

test('as fotos vão na notação de array, na ordem escolhida', () => {
  const capa = new File(['x'], 'capa.png', { type: 'image/png' })
  const sala = new File(['x'], 'sala.png', { type: 'image/png' })

  const data = buildAdFormData(emptyAdForm('sale'), { images: [capa, sala] })

  // A primeira é a capa: a ordem de envio é a ordem da galeria.
  assert.deepEqual(data.getAll('images[]').map((file) => file.name), ['capa.png', 'sala.png'])
  assert.equal(buildAdFormData(emptyAdForm('sale')).get('images[]'), null)
})

test(`no máximo ${MAX_IMAGES} fotos saem no corpo`, () => {
  const images = Array.from(
    { length: MAX_IMAGES + 2 },
    (_, index) => new File(['x'], `foto-${index}.png`, { type: 'image/png' }),
  )

  assert.equal(buildAdFormData(emptyAdForm('sale'), { images }).getAll('images[]').length, MAX_IMAGES)
})

test('o modelo 3D é opcional e viaja como model_3d', () => {
  const model = new File(['x'], 'casa.glb', { type: 'model/gltf-binary' })

  assert.equal(buildAdFormData(emptyAdForm('sale'), { model }).get('model_3d').name, 'casa.glb')
  assert.equal(buildAdFormData(emptyAdForm('sale')).get('model_3d'), null)
})

test('serviço não envia modelo 3D, mesmo se um arquivo estiver escolhido', () => {
  const model = new File(['x'], 'casa.glb', { type: 'model/gltf-binary' })

  // Trocar o tipo para serviço depois de escolher o modelo não pode mandar um
  // .glb de imóvel junto de uma faxina.
  assert.equal(buildAdFormData(emptyAdForm('service'), { model }).get('model_3d'), null)
})

test('a edição manda o modelo novo e o pedido de remoção', () => {
  const model = new File(['x'], 'novo.glb', { type: 'model/gltf-binary' })
  const base = toFormValues({ ad_type: 'sale' })

  assert.equal(buildAdUpdateFormData(base, { model }).get('model_3d').name, 'novo.glb')
  assert.equal(buildAdUpdateFormData(base, { removeModel: true }).get('remove_model_3d'), '1')
  assert.equal(buildAdUpdateFormData(base).get('remove_model_3d'), null)
})

// --- edição ---------------------------------------------------------------

test('toFormValues traduz nulos em string vazia para o input controlado', () => {
  const values = toFormValues({
    ad_type: 'rent', status: 'Paused', title: 'Apto', city_id: 3, price: 2500,
    area: null, floor: null, address: null, rooms: 2, amenities: ['Pool'],
  })

  assert.equal(values.ad_type, 'rent')
  assert.equal(values.status, 'Paused')
  assert.equal(values.area, '')
  assert.equal(values.floor, '')
  assert.equal(values.address, '')
  assert.equal(values.rooms, '2')
  assert.deepEqual(values.amenities, ['Pool'])
})

test('toFormValues assume publicado quando a situação não vem', () => {
  assert.equal(toFormValues({ ad_type: 'sale' }).status, 'Active')
})

test('a edição envia campos em branco, para permitir apagar um opcional', () => {
  const values = { ...toFormValues({ ad_type: 'sale' }), title: 'Casa', area: '' }

  const data = entries(buildAdUpdateFormData(values))

  // '' vira null no Laravel: é assim que um campo opcional é limpo. Omitir o
  // campo, como faz a criação, manteria o valor antigo.
  assert.equal(data.area[0], '')
  assert.equal(data.title[0], 'Casa')
})

test('sem comodidades marcadas a edição manda o campo escalar em branco', () => {
  const data = entries(buildAdUpdateFormData({ ...toFormValues({ ad_type: 'sale' }), amenities: [] }))

  // multipart não expressa array vazio; o escalar em branco chega como null e
  // limpa a lista no backend
  assert.equal(data.amenities[0], '')
  assert.equal(data['amenities[]'], undefined)
})

test('com comodidades marcadas a edição usa a notação de array', () => {
  const values = { ...toFormValues({ ad_type: 'sale' }), amenities: ['Pool', 'Elevator'] }

  const data = entries(buildAdUpdateFormData(values))

  assert.deepEqual(data['amenities[]'], ['Pool', 'Elevator'])
  assert.equal(data.amenities, undefined)
})

test('a edição de serviço não envia campos de imóvel', () => {
  const data = entries(buildAdUpdateFormData(toFormValues({ ad_type: 'service' })))

  assert.equal(data.category[0], 'Mudanças')
  assert.equal(data.rooms, undefined)
  assert.equal(data['amenities[]'], undefined)
})

test('fotos novas e removidas viajam na mesma requisição', () => {
  const image = new File(['x'], 'nova.png', { type: 'image/png' })

  const data = entries(
    buildAdUpdateFormData(toFormValues({ ad_type: 'sale' }), {
      images: [image],
      removeMediaIds: [7, 9],
    }),
  )

  assert.equal(data['images[]'].length, 1)
  assert.deepEqual(data['remove_media_ids[]'], ['7', '9'])
})

// ─────────────── "Fazer orçamento" ───────────────

test('isQuote só vale para serviço com a cobrança de orçamento', () => {
  assert.equal(isQuote({ ad_type: 'service', price_unit: SERVICE_QUOTE }), true)
  assert.equal(isQuote({ ad_type: 'service', price_unit: 'por hora' }), false)
  assert.equal(isQuote({ ad_type: 'sale', price_unit: SERVICE_QUOTE }), false)
})

/** O preço digitado antes de trocar para orçamento não pode ir para a vitrine. */
test('orçamento não envia preço na criação, mesmo com um valor digitado', () => {
  const values = {
    ...emptyAdForm('service'),
    title: 'Reforma',
    city_id: 1,
    price: 350,
    category: 'Reformas',
    price_unit: SERVICE_QUOTE,
  }

  const data = entries(buildAdFormData(values))

  assert.equal(data.price, undefined)
  assert.equal(data.price_unit[0], SERVICE_QUOTE)
})

test('na edição, orçamento manda o preço em branco para apagá-lo', () => {
  const values = { ...toFormValues({ ad_type: 'service', price: 90 }), price_unit: SERVICE_QUOTE }

  assert.equal(buildAdUpdateFormData(values).get('price'), '')
})

test('serviço com cobrança comum continua enviando o preço', () => {
  const values = { ...toFormValues({ ad_type: 'service', price: 90 }), price_unit: 'por hora' }

  assert.equal(buildAdUpdateFormData(values).get('price'), '90')
})

// ─────────────── serviço sem modelo 3D ───────────────

test('a edição de serviço não envia modelo 3D nem pedido de remoção', () => {
  const model = new File(['x'], 'casa.glb', { type: 'model/gltf-binary' })

  const data = buildAdUpdateFormData(toFormValues({ ad_type: 'service' }), { model, removeModel: true })

  assert.equal(data.get('model_3d'), null)
  assert.equal(data.get('remove_model_3d'), null)
})

// ─────────────── limite de fotos ───────────────

test('fitImages aceita o que cabe e conta o que ficou de fora', () => {
  const files = ['a', 'b', 'c']

  assert.deepEqual(fitImages(files, 0), { accepted: files, rejected: 0 })
  assert.deepEqual(fitImages(files, MAX_IMAGES - 2), { accepted: ['a', 'b'], rejected: 1 })
  assert.deepEqual(fitImages(files, MAX_IMAGES), { accepted: [], rejected: 3 })
})

test('imageLimitNotice só fala quando algo ficou de fora', () => {
  assert.equal(imageLimitNotice(0), '')
  assert.match(imageLimitNotice(1), /1 foto ficou de fora/)
  assert.match(imageLimitNotice(3), /3 fotos ficaram de fora/)
})

/** O Laravel devolve o erro de cada foto pela posição dela no envio. */
test('imagesError encontra o erro de uma foto pela posição', () => {
  assert.equal(imagesError({ 'images.2': 'Cada foto pode ter no máximo 5 MB' }), 'Cada foto pode ter no máximo 5 MB')
  assert.equal(imagesError({ images: 'São no máximo 8 fotos' }), 'São no máximo 8 fotos')
  assert.equal(imagesError({ 'images.0': undefined, title: 'x' }), '')
})
