import test from 'node:test'
import assert from 'node:assert/strict'

import {
  AMENITIES,
  MAX_IMAGES,
  MODEL_MAX_MB,
  SERVICE_QUOTE,
  UFS,
  asksAmbient,
  asksFloor,
  asksRooms,
  buildAdFormData,
  buildAdUpdateFormData,
  emptyAdForm,
  IMAGE_MAX_MB,
  IMAGE_ACCEPT,
  IMAGE_NOT_ALLOWED,
  fitImages,
  imageLimitNotice,
  imageRejectNotice,
  imagesError,
  isPropertyType,
  isQuote,
  modelFileError,
  screenImages,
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
    city_name: 'Campinas',
    city_uf: 'SP',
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
    city_name: 'Campinas',
    city_uf: 'SP',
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
  const values = { ...emptyAdForm('sale'), title: 'Casa', city_name: 'Campinas', city_uf: 'SP', price: 100, area: '', floor: '' }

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
    ad_type: 'rent', status: 'Paused', title: 'Apto', city_name: 'Campinas', city_uf: 'SP', price: 2500,
    area: null, floor: null, street: null, rooms: 2, amenities: ['Pool'],
  })

  assert.equal(values.ad_type, 'rent')
  assert.equal(values.status, 'Paused')
  assert.equal(values.area, '')
  assert.equal(values.floor, '')
  assert.equal(values.street, '')
  assert.equal(values.city_name, 'Campinas')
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
    city_name: 'Campinas',
    city_uf: 'SP',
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

test('screenImages barra o que a API recusaria: não-imagem e foto acima de 5 MB', () => {
  const mb = 1024 * 1024
  const ok = { name: 'ok.jpg', type: 'image/jpeg', size: 2 * mb }
  const exactly5 = { name: 'limite.png', type: 'image/png', size: IMAGE_MAX_MB * mb }
  const big = { name: 'grande.jpg', type: 'image/jpeg', size: IMAGE_MAX_MB * mb + 1 }
  const pdf = { name: 'planta.pdf', type: 'application/pdf', size: 1000 }

  const { valid, invalid } = screenImages([ok, big, pdf, exactly5])

  assert.deepEqual(valid, [ok, exactly5])
  assert.deepEqual(invalid, [
    { name: 'grande.jpg', reason: 'passa de 5 MB' },
    { name: 'planta.pdf', reason: IMAGE_NOT_ALLOWED },
  ])
})

test('screenImages só aceita JPG e PNG: GIF, WebP e afins são recusados com aviso', () => {
  const ok = [
    { name: 'a.jpg', type: 'image/jpeg', size: 1000 },
    { name: 'b.PNG', type: 'image/png', size: 1000 },
    // sem tipo informado pelo navegador: vale a extensão
    { name: 'c.JPEG', type: '', size: 1000 },
  ]
  const refused = [
    { name: 'animada.gif', type: 'image/gif', size: 1000 },
    { name: 'foto.webp', type: 'image/webp', size: 1000 },
    { name: 'iphone.heic', type: '', size: 1000 },
  ]

  const { valid, invalid } = screenImages([...ok, ...refused])

  assert.deepEqual(valid, ok)
  assert.deepEqual(
    invalid.map((item) => item.name),
    ['animada.gif', 'foto.webp', 'iphone.heic'],
  )
  assert.ok(invalid.every((item) => item.reason === IMAGE_NOT_ALLOWED))
  assert.match(imageRejectNotice(invalid), /animada\.gif não é permitido: envie só fotos em JPG ou PNG\./)
})

test('o seletor de fotos abre filtrado em JPG e PNG', () => {
  assert.equal(IMAGE_ACCEPT, '.jpg,.jpeg,.png,image/jpeg,image/png')
})

test('screenImages não recusa arquivo sem tipo informado; a API confere o conteúdo', () => {
  const unknown = { name: 'foto', type: '', size: 1000 }

  assert.deepEqual(screenImages([unknown]), { valid: [unknown], invalid: [] })
})

test('imageRejectNotice nomeia cada arquivo recusado e o motivo', () => {
  assert.equal(imageRejectNotice([]), '')
  assert.equal(
    imageRejectNotice([
      { name: 'grande.jpg', reason: 'passa de 5 MB' },
      { name: '', reason: 'não é uma imagem' },
    ]),
    'grande.jpg passa de 5 MB. Arquivo não é uma imagem.',
  )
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

// ─────────────── formulário reformado ───────────────

test('a cidade vai como texto + UF, e não mais como id', () => {
  const values = { ...emptyAdForm('sale'), city_name: 'Campinas', city_uf: 'SP' }

  const data = entries(buildAdFormData(values))

  assert.equal(data.city_name[0], 'Campinas')
  assert.equal(data.city_uf[0], 'SP')
  assert.equal(data.city_id, undefined)
})

test('o endereço vai em partes, junto de condomínio e IPTU', () => {
  const values = {
    ...emptyAdForm('sale'),
    street: 'Avenida Paulista',
    number: '1578',
    complement: 'apto 42',
    price_condominium: 650,
    price_urban_property_tax: 1200,
  }

  const data = entries(buildAdFormData(values))

  assert.equal(data.street[0], 'Avenida Paulista')
  assert.equal(data.number[0], '1578')
  assert.equal(data.complement[0], 'apto 42')
  assert.equal(data.price_condominium[0], '650')
  assert.equal(data.price_urban_property_tax[0], '1200')
  assert.equal(data.address, undefined)
})

test('terreno não pede quartos, banheiros, vagas nem andar', () => {
  const land = { ...emptyAdForm('sale'), property_type: 'Land', rooms: 3, bathrooms: 1, parking: 2, floor: 4 }

  assert.equal(asksRooms(land), false)
  const data = entries(buildAdFormData(land))
  assert.equal(data.rooms, undefined)
  assert.equal(data.bathrooms, undefined)
  assert.equal(data.parking, undefined)
  assert.equal(data.floor, undefined)
})

test('andar só para apartamento e sala comercial', () => {
  assert.equal(asksFloor({ property_type: 'Apartment' }), true)
  assert.equal(asksFloor({ property_type: 'Commercial' }), true)
  assert.equal(asksFloor({ property_type: 'House' }), false)

  const house = { ...emptyAdForm('sale'), property_type: 'House', floor: 3 }
  assert.equal(entries(buildAdFormData(house)).floor, undefined)

  const apartment = { ...emptyAdForm('sale'), property_type: 'Apartment', floor: 3 }
  assert.equal(entries(buildAdFormData(apartment)).floor[0], '3')
})

test('o "ambiente" só vai no aluguel', () => {
  assert.equal(asksAmbient({ ad_type: 'rent' }), true)
  assert.equal(asksAmbient({ ad_type: 'sale' }), false)

  assert.equal(entries(buildAdFormData(emptyAdForm('sale'))).ambient_type, undefined)
  assert.equal(entries(buildAdFormData(emptyAdForm('rent'))).ambient_type[0], 'Whole')
})

test('a edição de um terreno também não manda os campos que não se aplicam', () => {
  const values = { ...toFormValues({ ad_type: 'sale', property_type: 'Land', rooms: 0 }) }

  const data = entries(buildAdUpdateFormData(values))

  assert.equal(data.rooms, undefined)
  assert.equal(data.floor, undefined)
  assert.equal(data.city_name[0], '')
})

test('toFormValues traz a cidade, as partes do endereço e os valores mensais', () => {
  const values = toFormValues({
    ad_type: 'sale', city_name: 'Campinas', city_uf: 'SP',
    street: 'Rua X', number: '13', complement: null, price_condominium: 300, price_urban_property_tax: null,
  })

  assert.equal(values.city_name, 'Campinas')
  assert.equal(values.city_uf, 'SP')
  assert.equal(values.street, 'Rua X')
  assert.equal(values.number, '13')
  assert.equal(values.complement, '')
  assert.equal(values.price_condominium, '300')
  assert.equal(values.price_urban_property_tax, '')
})

test('"Garagem" saiu das comodidades: o campo de vagas já cobre', () => {
  assert.equal(AMENITIES.some(({ value }) => value === 'Parking'), false)
  assert.equal(UFS.length, 27)
})

// ─────────────── modelo 3D ───────────────

test('modelo 3D: só .glb e até o limite', () => {
  const file = (name, size) => ({ name, size })

  assert.equal(modelFileError(null), '')
  assert.equal(modelFileError(file('casa.glb', 5 * 1024 * 1024)), '')
  assert.equal(modelFileError(file('CASA.GLB', 1024)), '')
  assert.match(modelFileError(file('casa.gltf', 1024)), /\.glb/)
  assert.match(modelFileError(file('casa.obj', 1024)), /\.glb/)
  assert.equal(modelFileError(file('casa.glb', MODEL_MAX_MB * 1024 * 1024 + 1)), `O modelo 3D passou de ${MODEL_MAX_MB} MB`)
})

test('cadastro imobiliário: subtipo do tipo certo, suítes e condições de venda vão na venda', () => {
  const body = entries(
    buildAdFormData({
      ...emptyAdForm('sale'),
      property_type: 'House',
      property_subtype: 'townhouse',
      suites: '1',
      land_area: '300',
      accepts_financing: '1',
      accepts_fgts: '0',
      rent_guarantees: ['guarantor'],
      available_from: '2026-12-01',
      advertiser_type: 'broker',
      creci: '123456-F',
    }),
  )

  assert.deepEqual(body.property_subtype, ['townhouse'])
  assert.deepEqual(body.suites, ['1'])
  assert.deepEqual(body.land_area, ['300'])
  assert.deepEqual(body.accepts_financing, ['1'])
  assert.deepEqual(body.accepts_fgts, ['0'])
  assert.deepEqual(body.creci, ['123456-F'])
  // aluguel não vale na venda
  assert.equal(body['rent_guarantees[]'], undefined)
  assert.equal(body.available_from, undefined)
})

test('cadastro imobiliário: no aluguel vão garantias e data; subtipo de outro tipo e CRECI de proprietário ficam fora', () => {
  const body = entries(
    buildAdFormData({
      ...emptyAdForm('rent'),
      property_type: 'Apartment',
      property_subtype: 'townhouse',
      land_area: '300',
      accepts_financing: '1',
      rent_guarantees: ['deposit', 'guarantee_insurance'],
      available_from: '2026-12-01',
      advertiser_type: 'owner',
      creci: '123456-F',
    }),
  )

  assert.deepEqual(body['rent_guarantees[]'], ['deposit', 'guarantee_insurance'])
  assert.deepEqual(body.available_from, ['2026-12-01'])
  assert.equal(body.property_subtype, undefined)
  assert.equal(body.land_area, undefined)
  assert.equal(body.accepts_financing, undefined)
  assert.equal(body.creci, undefined)
})

test('na edição, garantias vazias e subtipo em branco vão em branco para apagar', () => {
  const body = entries(buildAdUpdateFormData({ ...emptyAdForm('rent'), property_type: 'House' }))

  assert.deepEqual(body.rent_guarantees, [''])
  assert.deepEqual(body.property_subtype, [''])
})

test('toFormValues traz sim/não e listas do cadastro imobiliário', () => {
  const values = toFormValues({
    ad_type: 'sale',
    property_type: 'House',
    property_subtype: 'condo_house',
    accepts_financing: true,
    accepts_exchange: false,
    accepts_fgts: null,
    rent_guarantees: null,
    advertiser_type: 'agency',
    creci: 'J-12345',
  })

  assert.equal(values.property_subtype, 'condo_house')
  assert.equal(values.accepts_financing, '1')
  assert.equal(values.accepts_exchange, '0')
  assert.equal(values.accepts_fgts, '')
  assert.deepEqual(values.rent_guarantees, [])
  assert.equal(values.creci, 'J-12345')
})

test('os subtipos do formulário são exatamente os do enum PropertySubtype do backend', async () => {
  const { readFile } = await import('node:fs/promises')
  const { PROPERTY_SUBTYPES } = await import('../src/utils/adForm.js')
  const php = await readFile(new URL('../../Backend/app/Enum/PropertySubtype.php', import.meta.url), 'utf8')
  const backend = [...php.matchAll(/case \w+ = '([a-z_]+)';/g)].map((match) => match[1]).sort()
  const front = Object.values(PROPERTY_SUBTYPES).flat().map((item) => item.value).sort()

  assert.deepEqual(front, backend)
})

test('as comodidades do formulário são as do enum Amenities do backend (menos Garagem, que é o campo de vagas)', async () => {
  const { readFile } = await import('node:fs/promises')
  const php = await readFile(new URL('../../Backend/app/Enum/Amenities.php', import.meta.url), 'utf8')
  const backend = [...php.matchAll(/case \w+ = '([^']+)';/g)].map((match) => match[1]).filter((value) => value !== 'Parking').sort()

  assert.deepEqual(AMENITIES.map((item) => item.value).sort(), backend)
})

test('a escolha de mostrar os contatos do cadastro vai na criação, na edição e volta da API', () => {
  const values = { ...emptyAdForm('sale'), show_owner_phone: '0' }

  assert.deepEqual(entries(buildAdFormData(values)).show_owner_phone, ['0'])
  assert.deepEqual(entries(buildAdFormData(values)).show_owner_email, ['1'])
  assert.deepEqual(entries(buildAdUpdateFormData(values)).show_owner_phone, ['0'])
  assert.equal(toFormValues({ ad_type: 'sale', show_owner_email: false }).show_owner_email, '0')
  assert.equal(toFormValues({ ad_type: 'sale' }).show_owner_phone, '1')
})
