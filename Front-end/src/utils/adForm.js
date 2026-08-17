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

export const AMENITIES = [
  { value: 'Parking', label: 'Garagem' },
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

export const SERVICE_PRICE_UNITS = ['por hora', 'por diária', 'por serviço']

/** Campos exclusivos de imóvel, enviados só quando o tipo é compra ou aluguel. */
const PROPERTY_FIELDS = [
  'property_type',
  'ambient_type',
  'rooms',
  'bathrooms',
  'parking',
  'neighborhood',
  'area',
  'address',
  'postal_code',
  'floor',
  'construction_year',
]

/** Campos exclusivos de serviço. */
const SERVICE_FIELDS = ['category', 'price_unit']

const COMMON_FIELDS = ['ad_type', 'title', 'description', 'city_id', 'price']

export function isPropertyType(adType) {
  return adType === 'sale' || adType === 'rent'
}

export function emptyAdForm(adType = 'sale') {
  return {
    ad_type: adType,
    title: '',
    description: '',
    city_id: '',
    price: '',
    property_type: 'House',
    ambient_type: 'Whole',
    rooms: '',
    bathrooms: '',
    parking: '',
    neighborhood: '',
    area: '',
    address: '',
    postal_code: '',
    floor: '',
    construction_year: '',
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
export function buildAdFormData(values, { image = null, model = null } = {}) {
  const formData = new FormData()
  const forProperty = isPropertyType(values.ad_type)

  const fields = [
    ...COMMON_FIELDS,
    ...(forProperty ? PROPERTY_FIELDS : SERVICE_FIELDS),
  ]

  fields.forEach((field) => {
    const value = values[field]

    if (value === '' || value === null || value === undefined) return

    formData.append(field, String(value))
  })

  if (forProperty) {
    // Notação de array do PHP: sem os colchetes só o último valor chegaria.
    const amenities = values.amenities ?? []

    amenities.forEach((amenity) => formData.append('amenities[]', amenity))
  }

  if (image) formData.append('image', image)
  //modelo 3D é opcional e só existe para imóvel
  if (model && forProperty) formData.append('model_3d', model)

  return formData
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
    city_id: text(advertisement.city_id),
    price: text(advertisement.price),
    property_type: advertisement.property_type ?? base.property_type,
    ambient_type: advertisement.ambient_type ?? base.ambient_type,
    rooms: text(advertisement.rooms),
    bathrooms: text(advertisement.bathrooms),
    parking: text(advertisement.parking),
    neighborhood: text(advertisement.neighborhood),
    area: text(advertisement.area),
    address: text(advertisement.address),
    postal_code: text(advertisement.postal_code),
    floor: text(advertisement.floor),
    construction_year: text(advertisement.construction_year),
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
  { images = [], removeMediaIds = [], model = null, removeModel = false } = {},
) {
  const formData = new FormData()
  const forProperty = isPropertyType(values.ad_type)

  const fields = [
    'ad_type',
    'status',
    'title',
    'description',
    'city_id',
    'price',
    ...(forProperty ? PROPERTY_FIELDS : SERVICE_FIELDS),
  ]

  fields.forEach((field) => {
    const value = values[field]

    formData.append(field, value === null || value === undefined ? '' : String(value))
  })

  if (forProperty) {
    const amenities = values.amenities ?? []

    if (amenities.length === 0) {
      formData.append('amenities', '')
    } else {
      amenities.forEach((amenity) => formData.append('amenities[]', amenity))
    }
  }

  images.forEach((image) => formData.append('images[]', image))
  removeMediaIds.forEach((id) => formData.append('remove_media_ids[]', String(id)))

  if (model) formData.append('model_3d', model)
  if (removeModel) formData.append('remove_model_3d', '1')

  return formData
}
