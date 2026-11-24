import { ADVERTISER_TYPES, RENT_GUARANTEES, SALE_TERMS, SERVICE_QUOTE, subtypeLabel } from './adForm'

/**
 * Traduz o anúncio como a API entrega para o formato que o card consome.
 * A API manda o preço como número e o tipo de negócio no vocabulário do banco
 * ('Sale'/'Rent'); a apresentação em reais e em português mora aqui.
 */

const BRL = new Intl.NumberFormat('pt-BR', {
  style: 'currency',
  currency: 'BRL',
  minimumFractionDigits: 0,
  maximumFractionDigits: 0,
})

/** 'Sale' | 'Rent' | 'Season' → o vocabulário que o card já usa. */
export const BUSINESS_TYPE_TO_CARD_TYPE = {
  Sale: 'venda',
  Rent: 'aluguel',
  Season: 'temporada',
}

export function formatCurrency(value) {
  if (typeof value !== 'number' || !Number.isFinite(value)) return ''

  return BRL.format(value)
}

/**
 * Venda mostra o valor cheio; aluguel e temporada são recorrentes e precisam da
 * unidade, senão "R$ 3.200" se confunde com preço de compra.
 */
export function formatPrice(value, businessType) {
  const formatted = formatCurrency(value)
  if (!formatted) return ''

  if (businessType === 'Rent') return `${formatted}/mês`
  if (businessType === 'Season') return `${formatted}/diária`

  return formatted
}

export function formatServicePrice(value, unit) {
  // Orçamento não tem valor fixo: o espaço do preço diz isso, em vez de vazio.
  if (unit === SERVICE_QUOTE) return 'Sob orçamento'

  const formatted = formatCurrency(value)
  if (!formatted) return ''

  return unit ? `${formatted} ${unit}` : formatted
}

/**
 * Traduz a resposta de detalhe para o formato que PropertyDetails consome — o
 * mesmo componente que a tela inicial já usa com os dados de exemplo.
 *
 * O endereço exato não vem da API de propósito (a rota é pública), então a
 * página cai no bairro e cidade, e o mapa de rua não é exibido.
 */
export function toDetailProps(advertisement) {
  const isService = advertisement.kind === 'service'

  return {
    id: advertisement.id,
    kind: advertisement.kind,
    title: advertisement.title,
    description: advertisement.description,
    location: [advertisement.neighborhood, advertisement.location]
      .filter(Boolean)
      .join(' — '),
    type: isService ? null : BUSINESS_TYPE_TO_CARD_TYPE[advertisement.business_type] ?? null,
    price: isService
      ? formatServicePrice(advertisement.price, advertisement.price_unit)
      : formatPrice(advertisement.price, advertisement.business_type),
    bedrooms: advertisement.bedrooms,
    bathrooms: advertisement.bathrooms,
    area: advertisement.area,
    amenities: advertisement.amenities ?? [],
    category: advertisement.category,
    priceUnit: advertisement.price_unit,
    images: advertisement.images ?? [],
    image: advertisement.images?.[0] ?? null,
    isFavorited: Boolean(advertisement.is_favorited),
    owner: advertisement.owner ?? { name: null, contact_visible: false },
    // Contatos extras do anúncio: a API só os envia para quem está logado.
    contacts: advertisement.contacts ?? [],
    // Rua, número e CEP: a API só os envia para quem está autenticado.
    address: advertisement.address ?? null,
    propertyType: advertisement.property_type ?? null,
    // cadastro imobiliário completo (subtipo, suítes, condições, quem anuncia)
    propertySubtype: advertisement.property_subtype ?? null,
    suites: advertisement.suites ?? null,
    landArea: advertisement.land_area ?? null,
    businessType: advertisement.business_type ?? null,
    priceValue: typeof advertisement.price === 'number' ? advertisement.price : null,
    saleTerms: SALE_TERMS.filter(({ value }) => advertisement[value] === true).map(({ label }) => label),
    rentGuarantees: advertisement.rent_guarantees ?? [],
    availableFrom: advertisement.available_from ?? null,
    advertiserType: advertisement.advertiser_type ?? null,
    creci: advertisement.creci ?? null,
    parking: advertisement.parking ?? null,
    floor: advertisement.floor ?? null,
    constructionYear: advertisement.construction_year ?? null,
    condominium: advertisement.price_condominium ?? null,
    propertyTax: advertisement.price_urban_property_tax ?? null,
    publishedAt: advertisement.published_at ?? null,
    // Ponto no mapa (Street View) e até onde o endereço foi localizado.
    latitude: advertisement.latitude ?? null,
    longitude: advertisement.longitude ?? null,
    locationPrecision: advertisement.location_precision ?? null,
    // Tour 3D: o .glb só é baixado quando alguém clica em "Ver em 3D".
    model3dUrl: advertisement.model_3d ?? null,
    model3dSize: advertisement.model_3d_size ?? null,
  }
}

const PROPERTY_TYPE_LABELS = {
  House: 'Casa',
  Apartment: 'Apartamento',
  Land: 'Terreno',
  Commercial: 'Comercial',
  Rural: 'Rural',
  Other: 'Outro',
}

/** "Rua X, 42 - apto 3 — Bairro, Cidade/UF · CEP 00000-000"; vazio sem endereço. */
export function formatAddress(address) {
  if (!address) return ''

  const street = [address.street, address.number].filter(Boolean).join(', ')
  const line = [street, address.complement].filter(Boolean).join(' - ')
  const place = [address.neighborhood, [address.city, address.state].filter(Boolean).join('/')]
    .filter(Boolean)
    .join(', ')
  const main = [line, place].filter(Boolean).join(' — ')

  return address.postal_code ? `${main} · CEP ${address.postal_code}` : main
}

/** Dados da ficha além de quartos, banheiros e área; só o que o anúncio informou. */
export function propertyExtras(property) {
  const extras = []
  const add = (label, value) => {
    if (value !== null && value !== undefined && value !== '') extras.push({ label, value })
  }

  add('Tipo', subtypeLabel(property.propertyType, property.propertySubtype) || (PROPERTY_TYPE_LABELS[property.propertyType] ?? null))
  add('Suítes', property.suites)
  add('Área do terreno', property.landArea ? `${property.landArea} m²` : null)
  add('Vagas', property.parking)
  add('Andar', property.floor)
  add('Ano de construção', property.constructionYear)
  add('Condomínio', property.condominium ? formatCurrency(property.condominium) : null)
  add('IPTU', property.propertyTax ? formatCurrency(property.propertyTax) : null)

  // aluguel: o que se paga por mês de verdade (aluguel + condomínio + IPTU/12)
  if (property.businessType === 'Rent' && property.priceValue) {
    const monthly = property.priceValue + Number(property.condominium || 0) + Number(property.propertyTax || 0) / 12

    if (monthly > property.priceValue) add('Total mensal', formatCurrency(Math.round(monthly)))
  }

  // venda: preço por m², a conta que todo comprador faz
  if (property.businessType === 'Sale' && property.priceValue && Number(property.area) > 0) {
    add('Preço por m²', formatCurrency(Math.round(property.priceValue / Number(property.area))))
  }

  add('Condições', property.saleTerms?.length ? property.saleTerms.join(' · ') : null)
  add(
    'Garantias aceitas',
    property.rentGuarantees?.length
      ? property.rentGuarantees.map((value) => RENT_GUARANTEES.find((item) => item.value === value)?.label ?? value).join(' · ')
      : null,
  )

  const available = property.availableFrom ? new Date(`${property.availableFrom}T12:00:00`) : null
  add('Disponível a partir de', available && !Number.isNaN(available.getTime()) ? available.toLocaleDateString('pt-BR') : null)

  const advertiser = ADVERTISER_TYPES.find((item) => item.value === property.advertiserType)?.label
  add('Anunciado por', advertiser ? `${advertiser}${property.creci ? ` · CRECI ${property.creci}` : ''}` : null)

  const published = property.publishedAt ? new Date(property.publishedAt) : null
  add('Publicado em', published && !Number.isNaN(published.getTime()) ? published.toLocaleDateString('pt-BR') : null)

  return extras
}

/**
 * Um único formato de card para os dois tipos de anúncio: imóvel traz métricas
 * (quartos, banheiros, área), serviço traz a categoria.
 */
export function toCardProps(advertisement) {
  const isService = advertisement.kind === 'service'

  return {
    id: advertisement.id,
    kind: advertisement.kind,
    title: advertisement.title,
    image: advertisement.image,
    // Estado do coração segundo a conta que pediu a página; enquanto a lista
    // de favoritos não chega, é ele que evita o ícone piscar de vazio a cheio.
    isFavorited: Boolean(advertisement.is_favorited),
    location: advertisement.location ?? '',
    type: isService ? null : BUSINESS_TYPE_TO_CARD_TYPE[advertisement.business_type] ?? null,
    category: isService ? advertisement.category : null,
    price: isService
      ? formatServicePrice(advertisement.price, advertisement.price_unit)
      : formatPrice(advertisement.price, advertisement.business_type),
    bedrooms: isService ? null : advertisement.bedrooms,
    bathrooms: isService ? null : advertisement.bathrooms,
    area: isService ? null : advertisement.area,
  }
}

/**
 * Junta a página seguinte à lista já exibida, sem repetir anúncio. A vitrine
 * ordena do mais novo para o mais antigo: um anúncio publicado entre um
 * "carregar mais" e outro empurra a paginação uma casa, e o último item da
 * página anterior reapareceria no começo da próxima.
 */
export function appendUniqueById(current, incoming) {
  const seen = new Set(current.map((item) => item.id))

  return [...current, ...incoming.filter((item) => !seen.has(item.id))]
}
