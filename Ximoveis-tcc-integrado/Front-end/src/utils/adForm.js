/**
 * Opções e montagem do formulário de anúncio.
 *
 * Os valores enviados são exatamente os aceitos por AdvertisementStoreRequest e
 * pelos enums do backend; os rótulos ficam separados porque só existem para
 * leitura. Trocar um rótulo aqui não pode alterar o que vai para a API.
 */

export const AD_TYPES = [
  { value: 'sale', label: 'Compra', hint: 'Imóvel à venda' },
  { value: 'rent', label: 'Aluguel', hint: 'Imóvel para alugar' },
  { value: 'service', label: 'Serviço', hint: 'Serviço para imóveis' },
]

export const PROPERTY_TYPES = [
  { value: 'House', label: 'Casa' },
  { value: 'Apartment', label: 'Apartamento' },
  { value: 'Land', label: 'Terreno' },
  { value: 'Commercial', label: 'Comercial' },
  { value: 'Rural', label: 'Rural' },
  { value: 'Other', label: 'Outro' },
]

export const AMBIENT_TYPES = [
  { value: 'Whole', label: 'Imóvel inteiro' },
  { value: 'Private', label: 'Quarto privativo' },
  { value: 'Shared', label: 'Espaço compartilhado' },
  { value: 'Other', label: 'Outro' },
]

/**
 * "Garagem" saiu da lista: repetia o campo "Vagas de garagem". Anúncios
 * antigos que a têm continuam com ela (o valor segue no estado e é reenviado).
 */
export const AMENITIES = [
  { value: 'Pool', label: 'Piscina' },
  { value: 'Gym', label: 'Academia' },
  { value: 'Elevator', label: 'Elevador' },
  { value: 'Ordinance', label: 'Portaria' },
  { value: 'Furnished', label: 'Mobiliado' },
  { value: 'Air Conditioning', label: 'Ar-condicionado' },
  { value: 'Terrace', label: 'Varanda' },
  { value: 'Grill', label: 'Churrasqueira' },
  { value: 'Leisure Area', label: 'Área de lazer' },
  { value: 'Pet Friendly', label: 'Aceita pets' },
  { value: 'Accessibility', label: 'Acessibilidade' },
]

export const SERVICE_CATEGORIES = [
  'Mudanças',
  'Manutenção',
  'Limpeza',
  'Montagem',
  'Reformas',
  'Jardinagem',
]

/**
 * Cobrança sem valor fixo: com ela o campo de preço sai do formulário e o
 * serviço é gravado sem preço. Mesmo texto de AdvertisementStoreRequest::SERVICE_QUOTE.
 */
export const SERVICE_QUOTE = 'Fazer orçamento'

export const SERVICE_PRICE_UNITS = ['por hora', 'por diária', 'por serviço', SERVICE_QUOTE]

/** Fotos por anúncio, somando criação e edição; a primeira é a capa. Mesmo teto da API. */
export const MAX_IMAGES = 8

/** Limite do modelo 3D; o mesmo MODEL_3D_MAX_MB do back-end. */
export const MODEL_MAX_MB = 50

/**
 * Confere o modelo 3D escolhido antes do envio, para o erro aparecer na hora
 * e não depois de subir 50 MB. A API confere de novo, inclusive o conteúdo.
 */
export function modelFileError(file) {
  if (!file) return ''

  if (!file.name.toLowerCase().endsWith('.glb')) {
    return 'Envie o modelo em .glb (no Blender: Arquivo > Exportar > glTF 2.0, formato .glb)'
  }

  if (file.size > MODEL_MAX_MB * 1024 * 1024) return `O modelo 3D passou de ${MODEL_MAX_MB} MB`

  return ''
}

/** As 27 UFs, em ordem alfabética, para o seletor ao lado da cidade. */
export const UFS = [
  'AC', 'AL', 'AM', 'AP', 'BA', 'CE', 'DF', 'ES', 'GO', 'MA', 'MG', 'MS', 'MT', 'PA',
  'PB', 'PE', 'PI', 'PR', 'RJ', 'RN', 'RO', 'RR', 'RS', 'SC', 'SE', 'SP', 'TO',
]

/** Campos exclusivos de imóvel, enviados só quando o tipo é compra ou aluguel. */
const PROPERTY_FIELDS = [
  'property_type',
  'ambient_type',
  'rooms',
  'bathrooms',
  'parking',
  'neighborhood',
  'area',
  'postal_code',
  'street',
  'number',
  'complement',
  'floor',
  'construction_year',
  'price_condominium',
  'price_urban_property_tax',
]

/**
 * O ponto que o anunciante confirmou no mapa (passo "Ponto no mapa"). Vai junto
 * com os campos de imóvel, mas só quando os dois existem: metade de um ponto a
 * API recusa.
 */
const PIN_FIELDS = ['latitude', 'longitude']

/**
 * Campos que dizem onde o imóvel fica. Mudar qualquer um deles desfaz o ponto
 * confirmado no mapa: ele foi posto para o endereço anterior.
 */
export const ADDRESS_FIELDS = ['street', 'number', 'neighborhood', 'postal_code', 'city_name', 'city_uf']

/** Há um ponto confirmado no mapa (os dois valores preenchidos)? */
export function hasPin(values) {
  return PIN_FIELDS.every((field) => values[field] !== '' && values[field] != null)
}

/**
 * Aplica uma mudança ao formulário. Se ela mexe no endereço de verdade (o
 * valor mudou, não foi só reenviado), o ponto confirmado no mapa é apagado.
 */
export function applyChanges(values, changes) {
  const next = { ...values, ...changes }
  const movedAddress = ADDRESS_FIELDS.some(
    (field) => field in changes && String(changes[field] ?? '') !== String(values[field] ?? ''),
  )

  return movedAddress ? { ...next, latitude: '', longitude: '' } : next
}

/** Campos exclusivos de serviço. */
const SERVICE_FIELDS = ['category', 'price_unit']

const COMMON_FIELDS = ['ad_type', 'title', 'description', 'city_name', 'city_uf', 'price']

export function isPropertyType(adType) {
  return adType === 'sale' || adType === 'rent'
}

/** Terreno não tem cômodos nem vagas. */
export function asksRooms(values) {
  return values.property_type !== 'Land'
}

/** Só apartamento e sala comercial ficam num andar. */
export function asksFloor(values) {
  return values.property_type === 'Apartment' || values.property_type === 'Commercial'
}

/** "Imóvel inteiro / quarto privativo / compartilhado" só faz sentido no aluguel. */
export function asksAmbient(values) {
  return values.ad_type === 'rent'
}

/**
 * Os campos de imóvel que valem para o tipo escolhido. Os que não se aplicam
 * (quartos de um terreno, andar de uma casa) ficam fora da tela e do envio, e
 * a API grava o padrão deles.
 */
function propertyFieldsFor(values) {
  return PROPERTY_FIELDS.filter((field) => {
    if (['rooms', 'bathrooms', 'parking'].includes(field)) return asksRooms(values)
    if (field === 'floor') return asksFloor(values)
    if (field === 'ambient_type') return asksAmbient(values)
    return true
  })
}

/** Serviço com a cobrança "Fazer orçamento", que dispensa o preço. */
export function isQuote(values) {
  return values.ad_type === 'service' && values.price_unit === SERVICE_QUOTE
}

export function emptyAdForm(adType = 'sale') {
  return {
    ad_type: adType,
    title: '',
    description: '',
    city_name: '',
    city_uf: '',
    price: '',
    property_type: 'House',
    ambient_type: 'Whole',
    rooms: '',
    bathrooms: '',
    parking: '',
    neighborhood: '',
    area: '',
    postal_code: '',
    street: '',
    number: '',
    complement: '',
    latitude: '',
    longitude: '',
    floor: '',
    construction_year: '',
    price_condominium: '',
    price_urban_property_tax: '',
    amenities: [],
    category: SERVICE_CATEGORIES[0],
    price_unit: SERVICE_PRICE_UNITS[0],
  }
}

/**
 * Monta o corpo multipart. Campos vazios ficam de fora em vez de irem como
 * string vazia: o backend trata `null` e `''` de formas diferentes em regras
 * `nullable|integer`, e um '' viraria erro de validação num campo opcional.
 *
 * Os campos do tipo que não foi escolhido também não são enviados — mandar
 * `rooms` num anúncio de faxina só sujaria a requisição.
 */
export function buildAdFormData(values, { images = [], model = null } = {}) {
  const formData = new FormData()
  const forProperty = isPropertyType(values.ad_type)
  const quote = isQuote(values)

  const fields = [
    ...COMMON_FIELDS,
    ...(forProperty ? propertyFieldsFor(values) : SERVICE_FIELDS),
  ]

  fields.forEach((field) => {
    const value = values[field]

    if (value === '' || value === null || value === undefined) return
    // O último preço digitado antes de trocar para orçamento ficaria na vitrine
    // como se fosse cobrado.
    if (field === 'price' && quote) return

    formData.append(field, String(value))
  })

  if (forProperty) {
    // Notação de array do PHP: sem os colchetes só o último valor chegaria.
    const amenities = values.amenities ?? []

    amenities.forEach((amenity) => formData.append('amenities[]', amenity))

    // Sem ponto confirmado nada vai, e a API localiza o imóvel pelo endereço.
    if (hasPin(values)) PIN_FIELDS.forEach((field) => formData.append(field, String(values[field])))
  }

  // A ordem de envio é a ordem da galeria: a primeira foto é a capa.
  images.slice(0, MAX_IMAGES).forEach((image) => formData.append('images[]', image))
  //modelo 3D é opcional e só existe para imóvel
  if (model && forProperty) formData.append('model_3d', model)

  return formData
}

/**
 * O ponto que o anúncio já tem no mapa (confirmado ou vindo do
 * geocodificador), para o mapa da edição abrir nele. Null quando não há.
 */
export function savedPoint(advertisement) {
  const latitude = Number(advertisement?.latitude)
  const longitude = Number(advertisement?.longitude)

  if (advertisement?.latitude == null || advertisement?.longitude == null) return null
  if (!Number.isFinite(latitude) || !Number.isFinite(longitude)) return null

  return { latitude, longitude, precision: advertisement.location_precision ?? null }
}

/** Situações que o dono controla; as demais são decisão da moderação. */
export const AD_STATUSES = [
  { value: 'Active', label: 'Publicado' },
  { value: 'Paused', label: 'Pausado' },
  { value: 'Closed', label: 'Encerrado' },
]

/**
 * A API devolve o anúncio já no vocabulário do formulário, mas com nulos onde o
 * input precisa de string vazia — um `value={null}` deixaria o campo sem
 * controle do React.
 */
export function toFormValues(advertisement) {
  const base = emptyAdForm(advertisement.ad_type ?? 'sale')
  const text = (value) => (value === null || value === undefined ? '' : String(value))

  return {
    ...base,
    ad_type: advertisement.ad_type ?? base.ad_type,
    status: advertisement.status ?? 'Active',
    title: text(advertisement.title),
    description: text(advertisement.description),
    city_name: text(advertisement.city_name),
    city_uf: text(advertisement.city_uf),
    price: text(advertisement.price),
    property_type: advertisement.property_type ?? base.property_type,
    ambient_type: advertisement.ambient_type ?? base.ambient_type,
    rooms: text(advertisement.rooms),
    bathrooms: text(advertisement.bathrooms),
    parking: text(advertisement.parking),
    neighborhood: text(advertisement.neighborhood),
    area: text(advertisement.area),
    postal_code: text(advertisement.postal_code),
    street: text(advertisement.street),
    number: text(advertisement.number),
    complement: text(advertisement.complement),
    // Só o ponto que o dono já confirmou volta como confirmado; o que veio do
    // geocodificador serve de ponto de partida do mapa (veja savedPoint).
    latitude: advertisement.location_pinned ? text(advertisement.latitude) : '',
    longitude: advertisement.location_pinned ? text(advertisement.longitude) : '',
    floor: text(advertisement.floor),
    construction_year: text(advertisement.construction_year),
    price_condominium: text(advertisement.price_condominium),
    price_urban_property_tax: text(advertisement.price_urban_property_tax),
    amenities: advertisement.amenities ?? [],
    category: advertisement.category ?? base.category,
    price_unit: advertisement.price_unit ?? base.price_unit,
  }
}

/**
 * Na edição o formulário envia o estado inteiro, inclusive o que ficou em
 * branco: só assim é possível apagar um campo opcional. O Laravel converte
 * string vazia em null antes de validar, então um campo limpo chega como nulo
 * e não como texto vazio.
 *
 * O mesmo vale para as comodidades: sem nenhuma marcada não há como escrever um
 * array vazio em multipart, então vai o campo escalar em branco, que chega como
 * nulo e limpa a lista.
 */
export function buildAdUpdateFormData(
  values,
  { images = [], removeMediaIds = [], mediaOrder = [], model = null, removeModel = false } = {},
) {
  const formData = new FormData()
  const forProperty = isPropertyType(values.ad_type)
  const quote = isQuote(values)

  const fields = [
    'ad_type',
    'status',
    'title',
    'description',
    'city_name',
    'city_uf',
    'price',
    ...(forProperty ? propertyFieldsFor(values) : SERVICE_FIELDS),
  ]

  fields.forEach((field) => {
    // Orçamento manda o preço em branco: é assim que o valor antigo é apagado.
    const value = field === 'price' && quote ? '' : values[field]

    formData.append(field, value === null || value === undefined ? '' : String(value))
  })

  if (forProperty) {
    const amenities = values.amenities ?? []

    if (amenities.length === 0) {
      formData.append('amenities', '')
    } else {
      amenities.forEach((amenity) => formData.append('amenities[]', amenity))
    }

    // Ponto confirmado vai inteiro; sem ele vão os dois em branco, e a API
    // mantém as coordenadas (ou refaz pelo endereço, se o endereço mudou).
    const pinned = hasPin(values)

    PIN_FIELDS.forEach((field) => formData.append(field, pinned ? String(values[field]) : ''))
  }

  images.forEach((image) => formData.append('images[]', image))
  removeMediaIds.forEach((id) => formData.append('remove_media_ids[]', String(id)))
  // Ordem das fotos que ficam (a primeira é a capa); as novas entram depois.
  mediaOrder
    .filter((id) => !removeMediaIds.includes(id))
    .forEach((id) => formData.append('media_order[]', String(id)))

  // Serviço não tem visualização 3D; a API recusaria o arquivo.
  if (forProperty && model) formData.append('model_3d', model)
  if (forProperty && removeModel) formData.append('remove_model_3d', '1')

  return formData
}

/**
 * Move um item da lista uma casa para trás (-1) ou para a frente (+1),
 * devolvendo uma lista nova. Fora dos limites, devolve a mesma lista.
 */
export function moveItem(list, index, direction) {
  const target = index + direction

  if (index < 0 || index >= list.length || target < 0 || target >= list.length) return list

  const next = [...list]
  ;[next[index], next[target]] = [next[target], next[index]]

  return next
}

/**
 * Quantas das fotos escolhidas cabem no anúncio, dado quantas ele já tem. O
 * excedente é descartado aqui, e não na API: recusar o lote inteiro por causa
 * de uma foto a mais obrigaria a escolher tudo de novo.
 */
export function fitImages(chosen, currentCount) {
  const room = Math.max(MAX_IMAGES - currentCount, 0)

  return { accepted: chosen.slice(0, room), rejected: Math.max(chosen.length - room, 0) }
}

/** Tamanho máximo de cada foto; o mesmo `images.*: max:5120` (KB) da API. */
export const IMAGE_MAX_MB = 5

/**
 * Separa, antes do envio, as fotos que a API recusaria (não é imagem ou passa
 * de 5 MB), para o aviso aparecer na hora e não só depois de salvar. A API
 * confere de novo, inclusive o conteúdo do arquivo.
 */
export function screenImages(chosen) {
  const valid = []
  const invalid = []

  chosen.forEach((file) => {
    if (file.type && !file.type.startsWith('image/')) {
      invalid.push({ name: file.name, reason: 'não é uma imagem' })
    } else if (file.size > IMAGE_MAX_MB * 1024 * 1024) {
      invalid.push({ name: file.name, reason: `passa de ${IMAGE_MAX_MB} MB` })
    } else {
      valid.push(file)
    }
  })

  return { valid, invalid }
}

/** Aviso para as fotos que não passaram em `screenImages`. */
export function imageRejectNotice(invalid) {
  if (!invalid.length) return ''

  return invalid.map(({ name, reason }) => `${name || 'Arquivo'} ${reason}.`).join(' ')
}

/** Aviso para quando parte das fotos escolhidas ficou fora do teto. */
export function imageLimitNotice(rejected) {
  if (!rejected) return ''

  const leftOut = rejected === 1 ? '1 foto ficou' : `${rejected} fotos ficaram`

  return `O limite é de ${MAX_IMAGES} fotos por anúncio: ${leftOut} de fora.`
}

/**
 * O Laravel devolve o erro de cada foto na posição dela (`images.2`); a tela
 * mostra um aviso só, embaixo da área de envio.
 */
export function imagesError(fieldErrors = {}) {
  if (fieldErrors.images) return fieldErrors.images

  const key = Object.keys(fieldErrors).find(
    (name) => name.startsWith('images.') && fieldErrors[name],
  )

  return key ? fieldErrors[key] : ''
}
