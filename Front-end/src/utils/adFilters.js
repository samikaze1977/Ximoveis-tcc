/**
 * Filtros da vitrine: o que a tela inicial e as abas Comprar, Alugar e Serviços
 * oferecem, e como isso vai e volta da URL.
 *
 * A URL é a fonte da verdade — não o estado de um componente. Assim a busca da
 * tela inicial vira simplesmente uma navegação para /comprar?q=..., o filtro
 * sobrevive a recarregar a página e o endereço pode ser compartilhado.
 *
 * A faixa de preço viaja como um parâmetro só (`price=300000-600000`, com as
 * pontas abertas em `1000000-`) e é aberta em `min_price`/`max_price` na hora
 * de falar com a API, que é como ela espera receber.
 */

export const EMPTY_FILTERS = {
  q: '',
  property_type: '',
  rooms: '',
  price: '',
  category: '',
}

export const ROOM_OPTIONS = [
  { value: '1', label: '1+ quarto' },
  { value: '2', label: '2+ quartos' },
  { value: '3', label: '3+ quartos' },
  { value: '4', label: '4+ quartos' },
]

/**
 * Venda, aluguel e serviço vivem em ordens de grandeza diferentes: uma faixa
 * única faria "até R$ 300 mil" aparecer na aba de faxina.
 */
const PRICE_RANGES = {
  sale: [
    { value: '-300000', label: 'Até R$ 300 mil' },
    { value: '300000-600000', label: 'R$ 300 mil a R$ 600 mil' },
    { value: '600000-1000000', label: 'R$ 600 mil a R$ 1 mi' },
    { value: '1000000-', label: 'Acima de R$ 1 mi' },
  ],
  rent: [
    { value: '-1500', label: 'Até R$ 1.500' },
    { value: '1500-3000', label: 'R$ 1.500 a R$ 3.000' },
    { value: '3000-6000', label: 'R$ 3.000 a R$ 6.000' },
    { value: '6000-', label: 'Acima de R$ 6.000' },
  ],
  service: [
    { value: '-100', label: 'Até R$ 100' },
    { value: '100-300', label: 'R$ 100 a R$ 300' },
    { value: '300-1000', label: 'R$ 300 a R$ 1.000' },
    { value: '1000-', label: 'Acima de R$ 1.000' },
  ],
}

/**
 * Qual conjunto de filtros a página mostra. Serviço não tem quarto nem tipo de
 * imóvel; imóvel não tem categoria de serviço.
 */
export function filterKindFor({ type, businessType }) {
  if (type === 'Service') return 'service'

  return businessType === 'Rent' ? 'rent' : 'sale'
}

export function priceRangesFor(kind) {
  return PRICE_RANGES[kind] ?? PRICE_RANGES.sale
}

/** Lê os filtros da barra de endereço; o que não estiver lá volta vazio. */
export function filtersFromParams(searchParams) {
  const read = (key) => searchParams.get(key) ?? ''

  return {
    q: read('q'),
    property_type: read('property_type'),
    rooms: read('rooms'),
    price: read('price'),
    category: read('category'),
  }
}

/**
 * Só o que está preenchido entra na URL: um `?q=&rooms=` vazio poluiria o
 * endereço e faria a página parecer filtrada quando não está.
 */
export function paramsFromFilters(filters) {
  return Object.fromEntries(
    Object.entries(filters)
      .map(([key, value]) => [key, typeof value === 'string' ? value.trim() : value])
      .filter(([, value]) => value !== '' && value != null),
  )
}

export function hasActiveFilters(filters) {
  return Object.keys(paramsFromFilters(filters)).length > 0
}

/**
 * Abre `price` nos dois campos que a API entende. A ponta ausente some do
 * envio: "acima de R$ 1 mi" é um piso sem teto, e mandar `max_price=` faria a
 * API recusar o valor vazio.
 */
function priceBounds(price) {
  if (!price) return {}

  const [min, max] = String(price).split('-')

  return {
    ...(min ? { min_price: min } : {}),
    ...(max ? { max_price: max } : {}),
  }
}

/**
 * Traduz os filtros da tela para os parâmetros da API. `type` e `business_type`
 * vêm da própria página (Comprar, Alugar, Serviços) e não dos filtros.
 */
export function toApiQuery(filters, { type, businessType } = {}) {
  const { q, property_type: propertyType, rooms, price, category } = filters

  return {
    ...(type ? { type } : {}),
    ...(businessType ? { business_type: businessType } : {}),
    ...(q?.trim() ? { q: q.trim() } : {}),
    ...(propertyType ? { property_type: propertyType } : {}),
    ...(rooms ? { rooms } : {}),
    ...(category ? { category } : {}),
    ...priceBounds(price),
  }
}
