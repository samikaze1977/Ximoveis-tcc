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

/**
 * O tipo detalhado de cada tipo principal (o mesmo PropertySubtype do
 * backend). O principal continua sendo o que filtra e busca: sobrado é Casa.
 */
export const PROPERTY_SUBTYPES = {
  House: [
    { value: 'single_story', label: 'Casa térrea' },
    { value: 'townhouse', label: 'Sobrado' },
    { value: 'condo_house', label: 'Casa de condomínio' },
    { value: 'village_house', label: 'Casa de vila' },
    { value: 'semi_detached', label: 'Casa geminada' },
    { value: 'backhouse', label: 'Edícula' },
  ],
  Apartment: [
    { value: 'standard_apartment', label: 'Apartamento padrão' },
    { value: 'penthouse', label: 'Cobertura' },
    { value: 'garden', label: 'Garden' },
    { value: 'duplex', label: 'Duplex' },
    { value: 'triplex', label: 'Triplex' },
    { value: 'loft', label: 'Loft' },
    { value: 'studio', label: 'Studio' },
    { value: 'kitnet', label: 'Kitnet' },
    { value: 'flat', label: 'Flat' },
  ],
  Land: [
    { value: 'urban_lot', label: 'Lote urbano' },
    { value: 'condo_lot', label: 'Lote em condomínio' },
    { value: 'commercial_lot', label: 'Terreno comercial' },
    { value: 'industrial_land', label: 'Área industrial' },
  ],
  Commercial: [
    { value: 'office', label: 'Sala comercial' },
    { value: 'office_suite', label: 'Conjunto comercial' },
    { value: 'store', label: 'Loja' },
    { value: 'business_point', label: 'Ponto comercial' },
    { value: 'warehouse', label: 'Galpão' },
    { value: 'commercial_building', label: 'Prédio comercial' },
    { value: 'commercial_house', label: 'Casa comercial' },
    { value: 'clinic', label: 'Consultório' },
    { value: 'hotel', label: 'Hotel / Pousada' },
  ],
  Rural: [
    { value: 'small_farm', label: 'Chácara' },
    { value: 'farm', label: 'Sítio' },
    { value: 'ranch', label: 'Fazenda' },
    { value: 'stud_farm', label: 'Haras' },
  ],
  Other: [
    { value: 'garage', label: 'Box / Garagem' },
    { value: 'storage', label: 'Depósito' },
  ],
}

/** Rótulo de um subtipo, para a página do anúncio; '' se não houver. */
export function subtypeLabel(type, subtype) {
  return (PROPERTY_SUBTYPES[type] ?? []).find((item) => item.value === subtype)?.label ?? ''
}

/** Garantias de aluguel (Lei 8.245/91, art. 37), as mesmas de RentGuarantee. */
export const RENT_GUARANTEES = [
  { value: 'guarantor', label: 'Fiador' },
  { value: 'deposit', label: 'Caução' },
  { value: 'guarantee_insurance', label: 'Seguro-fiança' },
  { value: 'capitalization_bond', label: 'Título de capitalização' },
]

/** Quem anuncia; corretor e imobiliária informam o CRECI (Lei 6.530/78). */
export const ADVERTISER_TYPES = [
  { value: 'owner', label: 'Proprietário' },
  { value: 'broker', label: 'Corretor(a)' },
  { value: 'agency', label: 'Imobiliária' },
]

/** Condições de venda, gravadas como sim/não. */
export const SALE_TERMS = [
  { value: 'accepts_financing', label: 'Aceita financiamento' },
  { value: 'accepts_fgts', label: 'Aceita FGTS' },
  { value: 'accepts_exchange', label: 'Aceita permuta' },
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
  { value: 'Backyard', label: 'Quintal' },
  { value: 'Laundry', label: 'Área de serviço' },
  { value: 'Built-in Wardrobes', label: 'Armários embutidos' },
  { value: 'Playground', label: 'Playground' },
  { value: 'Party Room', label: 'Salão de festas' },
  { value: 'Security 24h', label: 'Segurança 24h' },
  { value: 'Heated Pool', label: 'Piscina aquecida' },
  { value: 'Sauna', label: 'Sauna' },
  { value: 'Hot Tub', label: 'Hidromassagem' },
  { value: 'Gourmet Area', label: 'Espaço gourmet' },
  { value: 'Sports Court', label: 'Quadra poliesportiva' },
  { value: 'Tennis Court', label: 'Quadra de tênis' },
  { value: 'Playroom', label: 'Brinquedoteca' },
  { value: 'Coworking', label: 'Coworking' },
  { value: 'Bike Rack', label: 'Bicicletário' },
  { value: 'Garden', label: 'Jardim' },
  { value: 'Fireplace', label: 'Lareira' },
  { value: 'Closet', label: 'Closet' },
  { value: 'Home Office', label: 'Escritório' },
  { value: 'Planned Kitchen', label: 'Cozinha planejada' },
  { value: 'Solar Energy', label: 'Energia solar' },
  { value: 'Gas Heating', label: 'Aquecimento a gás' },
  { value: 'Generator', label: 'Gerador' },
  { value: 'Security Cameras', label: 'Câmeras de segurança' },
  { value: 'Electric Fence', label: 'Cerca elétrica' },
  { value: 'Electronic Gate', label: 'Portão eletrônico' },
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
export const MAX_IMAGES = 20

/** Contatos extras do anúncio: até três, só visíveis para quem está logado. */
export const MAX_CONTACTS = 3

export const CONTACT_TYPES = [
  { value: 'Phone', label: 'Telefone' },
  { value: 'Whatsapp', label: 'WhatsApp' },
  { value: 'E-mail', label: 'E-mail' },
  { value: 'Website', label: 'Site' },
]

/** A mensagem de erro do valor conforme o tipo (as regras de ContactService); '' se serve. */
export function contactValueError(type, value) {
  const text = String(value ?? '').trim()

  if (type === 'Phone' || type === 'Whatsapp') {
    const digits = text.replace(/\D/g, '')

    return digits.length >= 10 && digits.length <= 13 ? '' : 'Informe o telefone com DDD.'
  }

  if (type === 'E-mail') {
    return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(text) ? '' : 'Informe um e-mail válido.'
  }

  if (type === 'Website') {
    try {
      const url = new URL(/^[a-z][a-z0-9+.-]*:\/\//i.test(text) ? text : `https://${text}`)

      return ['http:', 'https:'].includes(url.protocol) && url.hostname.includes('.') ? '' : 'Informe um site válido.'
    } catch {
      return 'Informe um site válido.'
    }
  }

  return 'Escolha o tipo do contato.'
}

/** Linhas de contato com valor preenchido; as em branco são ignoradas. */
export function filledContacts(values) {
  return (values.contacts ?? []).filter((contact) => String(contact.value ?? '').trim() !== '')
}

/** Erros por linha, como `{ 'contacts.0.value': mensagem }`, na notação do Laravel. */
export function contactErrors(values) {
  const errors = {}
  const rows = values.contacts ?? []

  rows.forEach((contact, index) => {
    if (String(contact.value ?? '').trim() === '') return

    const error = contactValueError(contact.type, contact.value)

    if (error) errors[`contacts.${index}.value`] = error
  })

  return errors
}

function appendContacts(formData, values, { clearWhenEmpty }) {
  const filled = filledContacts(values).slice(0, MAX_CONTACTS)

  // Multipart não escreve array vazio: o campo em branco chega como nulo e a
  // API troca a lista por nenhuma.
  if (filled.length === 0) {
    if (clearWhenEmpty) formData.append('contacts', '')
    return
  }

  filled.forEach((contact, index) => {
    formData.append(`contacts[${index}][type]`, contact.type)
    formData.append(`contacts[${index}][name]`, String(contact.name ?? '').trim())
    formData.append(`contacts[${index}][value]`, String(contact.value).trim())
  })
}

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
  'property_subtype',
  'suites',
  'land_area',
  'accepts_financing',
  'accepts_fgts',
  'accepts_exchange',
  'available_from',
  'advertiser_type',
  'creci',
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

const COMMON_FIELDS = ['ad_type', 'title', 'description', 'city_name', 'city_uf', 'price', 'show_owner_phone', 'show_owner_email']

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

/** Terreno: a área já é a do terreno. Apartamento não tem terreno próprio. */
export function asksLandArea(values) {
  return !['Land', 'Apartment'].includes(values.property_type)
}

/** O subtipo escolhido pertence ao tipo atual? (trocar de tipo deixa o antigo para trás) */
export function validSubtype(values) {
  return (PROPERTY_SUBTYPES[values.property_type] ?? []).some((item) => item.value === values.property_subtype)
}

/** Corretor e imobiliária precisam do CRECI. */
export function asksCreci(values) {
  return values.advertiser_type === 'broker' || values.advertiser_type === 'agency'
}

/** Rótulo da área conforme o tipo: terreno, área útil (apartamento) ou construída. */
export function areaLabel(values) {
  if (values.property_type === 'Land') return 'Área do terreno (m²)'
  if (values.property_type === 'Apartment') return 'Área útil (m²)'

  return 'Área construída (m²)'
}

/**
 * Os campos de imóvel que valem para o tipo escolhido. Os que não se aplicam
 * (quartos de um terreno, andar de uma casa) ficam fora da tela e do envio, e
 * a API grava o padrão deles.
 */
function propertyFieldsFor(values) {
  return PROPERTY_FIELDS.filter((field) => {
    if (['rooms', 'bathrooms', 'parking', 'suites'].includes(field)) return asksRooms(values)
    if (field === 'floor') return asksFloor(values)
    if (field === 'ambient_type') return asksAmbient(values)
    if (field === 'land_area') return asksLandArea(values)
    // em branco também vai: é assim que a edição apaga o subtipo
    if (field === 'property_subtype') return validSubtype(values) || values.property_subtype === ''
    if (SALE_TERMS.some((term) => term.value === field)) return values.ad_type === 'sale'
    if (field === 'available_from') return values.ad_type === 'rent'
    if (field === 'creci') return asksCreci(values)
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
    property_subtype: '',
    suites: '',
    land_area: '',
    // sim/não como '1'/'0'; vazio = não informado
    accepts_financing: '',
    accepts_fgts: '',
    accepts_exchange: '',
    rent_guarantees: [],
    available_from: '',
    advertiser_type: '',
    creci: '',
    // telefone e e-mail do cadastro aparecem no anúncio? ('1' sim, '0' não)
    show_owner_phone: '1',
    show_owner_email: '1',
    contacts: [],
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

    if (values.ad_type === 'rent') {
      const guarantees = values.rent_guarantees ?? []

      guarantees.forEach((guarantee) => formData.append('rent_guarantees[]', guarantee))
    }

    // Sem ponto confirmado nada vai, e a API localiza o imóvel pelo endereço.
    if (hasPin(values)) PIN_FIELDS.forEach((field) => formData.append(field, String(values[field])))
  }

  appendContacts(formData, values, { clearWhenEmpty: false })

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
/** true/false/null da API para o '1'/'0'/'' do formulário. */
function yesNo(value) {
  if (value === true) return '1'
  if (value === false) return '0'
  return ''
}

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
    property_subtype: text(advertisement.property_subtype),
    suites: text(advertisement.suites),
    land_area: text(advertisement.land_area),
    accepts_financing: yesNo(advertisement.accepts_financing),
    accepts_fgts: yesNo(advertisement.accepts_fgts),
    accepts_exchange: yesNo(advertisement.accepts_exchange),
    rent_guarantees: advertisement.rent_guarantees ?? [],
    available_from: text(advertisement.available_from),
    advertiser_type: text(advertisement.advertiser_type),
    creci: text(advertisement.creci),
    show_owner_phone: advertisement.show_owner_phone === false ? '0' : '1',
    show_owner_email: advertisement.show_owner_email === false ? '0' : '1',
    contacts: (advertisement.contacts ?? []).map((contact) => ({
      type: contact.type,
      name: text(contact.name),
      value: text(contact.value),
    })),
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
    'show_owner_phone',
    'show_owner_email',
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

    // garantias: como as comodidades, lista vazia vai como campo em branco
    const guarantees = values.ad_type === 'rent' ? values.rent_guarantees ?? [] : []

    if (guarantees.length === 0) formData.append('rent_guarantees', '')
    else guarantees.forEach((guarantee) => formData.append('rent_guarantees[]', guarantee))

    // Ponto confirmado vai inteiro; sem ele vão os dois em branco, e a API
    // mantém as coordenadas (ou refaz pelo endereço, se o endereço mudou).
    const pinned = hasPin(values)

    PIN_FIELDS.forEach((field) => formData.append(field, pinned ? String(values[field]) : ''))
  }

  appendContacts(formData, values, { clearWhenEmpty: true })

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

/** Formatos de foto aceitos: os mesmos `mimes:jpg,jpeg,png` da API. */
const IMAGE_TYPES = ['image/jpeg', 'image/png']
const IMAGE_EXTENSIONS = ['jpg', 'jpeg', 'png']

/**
 * O `accept` do campo de fotos: o diálogo do Windows já abre filtrado em
 * JPG e PNG. Arrastar um arquivo para a área não passa por esse filtro, por
 * isso `screenImages` confere de novo.
 */
export const IMAGE_ACCEPT = '.jpg,.jpeg,.png,image/jpeg,image/png'

/** Motivo mostrado para um arquivo de formato não permitido. */
export const IMAGE_NOT_ALLOWED = 'não é permitido: envie só fotos em JPG ou PNG'

/** JPG ou PNG, pelo tipo; sem tipo, pela extensão; sem nenhum dos dois, a API decide. */
function isAllowedImage(file) {
  if (file.type) return IMAGE_TYPES.includes(file.type.toLowerCase())

  const name = String(file.name ?? '')
  const dot = name.lastIndexOf('.')

  return dot === -1 || IMAGE_EXTENSIONS.includes(name.slice(dot + 1).toLowerCase())
}

/**
 * Separa, antes do envio, as fotos que a API recusaria (formato que não é JPG
 * ou PNG, ou acima de 5 MB), para o aviso aparecer na hora e não só depois de
 * salvar. A API confere de novo, inclusive o conteúdo do arquivo.
 */
export function screenImages(chosen) {
  const valid = []
  const invalid = []

  chosen.forEach((file) => {
    if (!isAllowedImage(file)) {
      invalid.push({ name: file.name, reason: IMAGE_NOT_ALLOWED })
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

const DRAFT_FIELDS = Object.keys(emptyAdForm())

/** Campos que são listas de valores (o resto é texto). */
const LIST_FIELDS = ['amenities', 'rent_guarantees']

/**
 * O que vai para o rascunho: os campos do formulário, sem o que não é texto
 * (fotos e modelo 3D ficam de fora). Nulo vira vazio, como nos inputs.
 */
export function draftValues(values) {
  const picked = {}

  DRAFT_FIELDS.forEach((field) => {
    const value = values[field]

    if (LIST_FIELDS.includes(field)) picked[field] = Array.isArray(value) ? value : []
    else if (field === 'contacts') {
      picked[field] = (Array.isArray(value) ? value : []).map((contact) => ({
        type: contact.type,
        name: String(contact.name ?? ''),
        value: String(contact.value ?? ''),
      }))
    } else picked[field] = value === null || value === undefined ? '' : String(value)
  })

  return picked
}

/** Volta um rascunho salvo ao formato do formulário, ignorando o que não é campo conhecido. */
export function restoreDraft(saved) {
  const base = emptyAdForm(saved?.ad_type ?? 'sale')
  const restored = { ...base }

  DRAFT_FIELDS.forEach((field) => {
    const value = saved?.[field]

    if (value === null || value === undefined) return

    if (LIST_FIELDS.includes(field)) restored[field] = Array.isArray(value) ? value : []
    else if (field === 'contacts') {
      restored[field] = (Array.isArray(value) ? value : []).map((contact) => ({
        type: contact.type,
        name: String(contact.name ?? ''),
        value: String(contact.value ?? ''),
      }))
    } else restored[field] = String(value)
  })

  return restored
}

/** O endereço já começou a ser preenchido? Basta um campo dele com texto. */
export function hasAddressStarted(values) {
  return ADDRESS_FIELDS.some((field) => String(values[field] ?? '').trim() !== '')
}

/** Por quantos dias o rascunho fica guardado depois do último salvamento. */
export const DRAFT_VALID_DAYS = 7

/** Dias que faltam para o rascunho vencer (arredondado para cima); null sem data válida. */
export function draftDaysLeft(expiresAt, now = Date.now()) {
  const remaining = new Date(expiresAt).getTime() - now

  if (!Number.isFinite(remaining)) return null

  return Math.max(0, Math.ceil(remaining / 86_400_000))
}
