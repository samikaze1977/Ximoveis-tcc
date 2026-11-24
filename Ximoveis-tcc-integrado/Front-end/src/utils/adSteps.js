/**
 * As etapas do formulário de anúncio e o que cada uma exige.
 *
 * Criar e editar usam as mesmas etapas. As regras daqui repetem, campo a
 * campo, as obrigatoriedades de AdvertisementStoreRequest: servem para o erro
 * aparecer na etapa em que a pessoa está, e não só no fim, depois do envio. A
 * API continua conferindo tudo de novo.
 */

import { asksCreci, asksRooms, contactErrors, isPropertyType, isQuote } from './adForm.js'

const PROPERTY_STEPS = [
  { id: 'type', label: 'Tipo', title: 'O que você quer anunciar?' },
  { id: 'location', label: 'Endereço', title: 'Onde fica o imóvel?' },
  { id: 'pin', label: 'Mapa', title: 'Confirme o ponto no mapa' },
  { id: 'details', label: 'Imóvel', title: 'Como é o imóvel?' },
  { id: 'price', label: 'Valores', title: 'Quanto custa?' },
  { id: 'media', label: 'Fotos', title: 'Mostre o imóvel' },
  { id: 'about', label: 'Anúncio', title: 'Título e descrição' },
]

const SERVICE_STEPS = [
  { id: 'type', label: 'Tipo', title: 'O que você quer anunciar?' },
  { id: 'service', label: 'Serviço', title: 'Qual serviço e onde você atende?' },
  { id: 'media', label: 'Fotos', title: 'Mostre o seu trabalho' },
  { id: 'about', label: 'Anúncio', title: 'Título e descrição' },
]

export function stepsFor(adType) {
  return isPropertyType(adType) ? PROPERTY_STEPS : SERVICE_STEPS
}

/** Em qual etapa cada campo é preenchido (os de imóvel e os de serviço). */
const PROPERTY_FIELD_STEP = {
  ad_type: 'type',
  status: 'type',
  postal_code: 'location',
  street: 'location',
  number: 'location',
  complement: 'location',
  address: 'location',
  neighborhood: 'location',
  city_name: 'location',
  city_uf: 'location',
  city_id: 'location',
  latitude: 'pin',
  longitude: 'pin',
  property_type: 'details',
  ambient_type: 'details',
  area: 'details',
  rooms: 'details',
  bathrooms: 'details',
  parking: 'details',
  floor: 'details',
  amenities: 'details',
  construction_year: 'details',
  property_subtype: 'details',
  suites: 'details',
  land_area: 'details',
  price: 'price',
  accepts_financing: 'price',
  accepts_fgts: 'price',
  accepts_exchange: 'price',
  rent_guarantees: 'price',
  available_from: 'price',
  advertiser_type: 'about',
  show_owner_phone: 'about',
  show_owner_email: 'about',
  creci: 'about',
  price_condominium: 'price',
  price_urban_property_tax: 'price',
  images: 'media',
  model_3d: 'media',
  title: 'about',
  description: 'about',
  contacts: 'about',
}

const SERVICE_FIELD_STEP = {
  ad_type: 'type',
  status: 'type',
  city_name: 'service',
  city_uf: 'service',
  city_id: 'service',
  category: 'service',
  price_unit: 'service',
  price: 'service',
  images: 'media',
  title: 'about',
  description: 'about',
  contacts: 'about',
}

/**
 * A etapa de um campo. O Laravel devolve erros de lista com a posição
 * ("images.2", "amenities.0"): vale o nome antes do ponto.
 */
export function stepOfField(field, adType) {
  const map = isPropertyType(adType) ? PROPERTY_FIELD_STEP : SERVICE_FIELD_STEP

  return map[String(field).split('.')[0]] ?? null
}

/**
 * A posição da primeira etapa que tem algum erro, para levar a pessoa até
 * ela quando a API recusa o envio. -1 quando nenhum erro pertence a uma etapa.
 */
export function firstStepWithError(errors, adType) {
  const steps = stepsFor(adType)
  const withError = new Set(
    Object.entries(errors ?? {})
      .filter(([, message]) => Boolean(message))
      .map(([field]) => stepOfField(field, adType)),
  )

  return steps.findIndex((step) => withError.has(step.id))
}

const blank = (value) => value === '' || value === null || value === undefined || String(value).trim() === ''

/** Número inteiro de 0 a 50 (quartos, banheiros, vagas). */
function countError(value, label) {
  if (blank(value)) return `Informe ${label}. Se não houver, digite 0.`

  const number = Number(value)

  if (!Number.isInteger(number) || number < 0 || number > 50) return 'Use um número inteiro de 0 a 50.'

  return ''
}

function priceError(value, label) {
  if (blank(value)) return `Informe ${label}.`
  if (!Number.isFinite(Number(value))) return 'Informe um valor válido.'
  if (!(Number(value) > 0)) return 'Informe um valor maior que zero.'

  return ''
}

function cityErrors(values) {
  const errors = {}

  if (blank(values.city_uf)) errors.city_uf = 'Escolha a UF.'
  if (blank(values.city_name)) errors.city_name = 'Informe a cidade.'

  return errors
}

const VALIDATORS = {
  location(values) {
    const errors = cityErrors(values)
    const cepDigits = String(values.postal_code ?? '').replace(/\D/g, '')

    if (cepDigits.length > 0 && cepDigits.length !== 8) errors.postal_code = 'O CEP tem 8 números.'
    if (blank(values.neighborhood)) errors.neighborhood = 'Informe o bairro.'

    return errors
  },

  details(values) {
    const errors = {}

    if (blank(values.area)) errors.area = 'Informe a área.'
    else if (!(Number(values.area) >= 1)) errors.area = 'A área precisa ser de pelo menos 1 m².'

    if (asksRooms(values)) {
      const rooms = countError(values.rooms, 'os quartos')
      const bathrooms = countError(values.bathrooms, 'os banheiros')
      const parking = countError(values.parking, 'as vagas')

      if (rooms) errors.rooms = rooms
      if (bathrooms) errors.bathrooms = bathrooms
      if (parking) errors.parking = parking

      if (!blank(values.suites)) {
        const suites = Number(values.suites)

        if (!Number.isInteger(suites) || suites < 0 || suites > 50) errors.suites = 'Use um número inteiro de 0 a 50.'
        else if (!rooms && suites > Number(values.rooms)) errors.suites = 'As suítes não podem passar do número de quartos.'
      }
    }

    if (!blank(values.land_area) && !(Number(values.land_area) >= 1)) {
      errors.land_area = 'A área do terreno precisa ser de pelo menos 1 m².'
    }

    return errors
  },

  price(values) {
    const error = priceError(values.price, values.ad_type === 'rent' ? 'o aluguel' : 'o preço')

    return error ? { price: error } : {}
  },

  service(values) {
    const errors = cityErrors(values)

    if (!isQuote(values)) {
      const error = priceError(values.price, 'o valor cobrado')

      if (error) errors.price = error
    }

    return errors
  },

  about(values) {
    const errors = {
      ...(blank(values.title) ? { title: 'Dê um título ao anúncio.' } : {}),
      ...contactErrors(values),
    }

    // alguém precisa conseguir falar com o anunciante (RF023)
    const ownerHidden = values.show_owner_phone === '0' && values.show_owner_email === '0'
    const hasExtra = (values.contacts ?? []).some((contact) => String(contact.value ?? '').trim() !== '')

    if (ownerHidden && !hasExtra) {
      errors.contacts = 'Deixe pelo menos um contato visível ou adicione outro.'
    }

    if (isPropertyType(values.ad_type) && asksCreci(values)) {
      const creci = String(values.creci ?? '').trim()

      if (!creci) errors.creci = 'Informe o CRECI: corretor e imobiliária precisam dele para anunciar.'
      else if (!/^(?=.*\d)[A-Za-z0-9/ .-]{3,20}$/.test(creci)) errors.creci = 'Informe o CRECI como no registro (ex.: 123456-F).'
    }

    return errors
  },
}

/**
 * Os erros da etapa, como `{ campo: mensagem }`; objeto vazio quando ela está
 * completa. Etapas sem regra obrigatória (tipo, ponto no mapa, fotos) nunca
 * travam o avanço.
 */
export function validateStep(stepId, values) {
  return VALIDATORS[stepId]?.(values) ?? {}
}

/** A primeira etapa incompleta, conferindo todas em ordem; -1 se nenhuma. */
export function firstIncompleteStep(values) {
  return stepsFor(values.ad_type).findIndex((step) => Object.keys(validateStep(step.id, values)).length > 0)
}

/** Todos os erros do formulário, somando as etapas. */
export function validateAllSteps(values) {
  return Object.assign({}, ...stepsFor(values.ad_type).map((step) => validateStep(step.id, values)))
}
