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
    owner: advertisement.owner ?? { name: null, contact_visible: false },
  }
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
