/**
 * Regras da busca no mapa que não dependem do Google nem do React, separadas
 * para serem testadas sem navegador.
 *
 * A busca vive na URL (/mapa?tab=comprar&q=...&rooms=2, ou /mapa?ai=texto), como
 * nas vitrines: dá para recarregar, voltar e compartilhar o endereço.
 */

import { filtersFromParams, paramsFromFilters, toApiQuery } from './adFilters.js'

/** A partir daqui a busca abre o mapa (bloco à esquerda, imóveis à direita). */
export const DESKTOP_QUERY = '(min-width: 1024px)'

/** Quantos imóveis cada página de resultados traz (o teto da API é 50). */
export const RESULTS_PER_PAGE = 50

/** Tamanho mínimo do pedido para a busca com IA, o mesmo do formulário. */
export const AI_MIN_LENGTH = 3

export function isDesktop() {
  return typeof window !== 'undefined' && Boolean(window.matchMedia?.(DESKTOP_QUERY).matches)
}

/** O endereço do mapa para uma busca normal (aba + filtros) ou com IA. */
export function mapUrlFor({ tab = 'comprar', filters = {}, ai = '' } = {}) {
  const text = String(ai ?? '').trim()
  const params = text ? { ai: text } : { tab, ...paramsFromFilters(filters) }

  return `/mapa?${new URLSearchParams(params).toString()}`
}

/** A busca que a URL descreve. Sem parâmetro nenhum é a busca "vazia": recomendados. */
export function searchFromParams(params) {
  const ai = (params.get('ai') ?? '').trim()

  return {
    mode: ai.length >= AI_MIN_LENGTH ? 'ai' : 'normal',
    ai,
    tab: params.get('tab') === 'alugar' ? 'alugar' : 'comprar',
    filters: filtersFromParams(params),
  }
}

/** Identifica a busca: mudou a chave, a lista recomeça. */
export function searchKey(search) {
  return search.mode === 'ai' ? `ai:${search.ai}` : `n:${search.tab}:${JSON.stringify(paramsFromFilters(search.filters))}`
}

/** Sem texto e sem filtro: o mapa mostra os imóveis recomendados (os mais recentes). */
export function isRecommendation(search) {
  return search.mode === 'normal' && Object.keys(paramsFromFilters(search.filters)).length === 0
}

/** Os parâmetros da vitrine (GET /advertisements) para uma busca normal. */
export function normalQuery(search, page = 1, area = null) {
  return {
    ...toApiQuery(search.filters, {
      type: 'Property',
      businessType: search.tab === 'alugar' ? 'Rent' : 'Sale',
    }),
    // a área que a pessoa está olhando no mapa (depois de arrastar ou dar zoom)
    ...(area ? roundArea(area) : {}),
    per_page: RESULTS_PER_PAGE,
    ...(page > 1 ? { page } : {}),
  }
}

/** A área com 5 casas decimais (~1 m): o bastante, e a URL da API fica curta. */
export function roundArea(area) {
  const round = (value) => Math.round(Number(value) * 1e5) / 1e5

  return { north: round(area.north), south: round(area.south), east: round(area.east), west: round(area.west) }
}

/** Identifica a área (para a lista recomeçar quando ela muda); '' sem área. */
export function areaKey(area) {
  if (!area) return ''

  const { north, south, east, west } = roundArea(area)

  return `${north},${south},${east},${west}`
}

/** O ponto está dentro da área? Sem área, tudo está. */
export function insideArea(point, area) {
  if (!area) return true
  if (!point) return false

  const lat = Number(point.lat)
  const lng = Number(point.lng)

  return lat <= area.north && lat >= area.south && lng <= Math.max(area.east, area.west) && lng >= Math.min(area.east, area.west)
}

/** Resposta da busca com IA no formato que a ilha usa. */
export function aiPage(response) {
  return {
    items: response?.advertisements ?? [],
    total: response?.total ?? response?.advertisements?.length ?? 0,
    lastPage: response?.last_page ?? 1,
    notes: Array.isArray(response?.notes) ? response.notes : [],
    unsupported: Array.isArray(response?.unsupported_criteria) ? response.unsupported_criteria : [],
  }
}

/** Resposta da vitrine no formato que a ilha usa. */
export function listingPage(response) {
  return {
    items: response?.data ?? [],
    total: response?.meta?.total ?? response?.data?.length ?? 0,
    lastPage: response?.meta?.last_page ?? 1,
    notes: [],
    unsupported: [],
  }
}

/** Junta duas listas sem repetir anúncio (a paginação pode deslocar uma casa). */
export function appendUnique(current, incoming) {
  const seen = new Set(current.map((item) => item.id))

  return [...current, ...incoming.filter((item) => !seen.has(item.id))]
}

/**
 * Preço curto para o pino: "R$ 410 mil", "R$ 2,15 mi" ou "R$ 3.500". Sem
 * valor, o pino aparece só como ponto.
 */
export function pinPriceLabel(value) {
  const price = Number(value)

  if (!Number.isFinite(price) || price <= 0) return ''

  if (price >= 1_000_000) {
    const millions = (price / 1_000_000).toFixed(2).replace(/0+$/, '').replace(/\.$/, '')

    return `R$ ${millions.replace('.', ',')} mi`
  }

  if (price >= 100_000) return `R$ ${Math.round(price / 1000)} mil`

  return `R$ ${Math.round(price).toLocaleString('pt-BR')}`
}

/**
 * Separa os resultados em quem tem pino no mapa e quem não tem (anúncio sem
 * localização válida). `pointsById` é o Map id → ponto de GET /map/points.
 */
export function matchPoints(items, pointsById) {
  const located = []
  const unlocated = []

  items.forEach((item) => {
    const point = pointsById.get(item.id)

    if (point) located.push({ item, point })
    else unlocated.push(item)
  })

  return { located, unlocated }
}

/** O retângulo que contém todos os pontos, para o mapa abrir na região. */
export function boundsOf(points) {
  if (points.length === 0) return null

  const lats = points.map((point) => Number(point.lat))
  const lngs = points.map((point) => Number(point.lng))

  return {
    north: Math.max(...lats),
    south: Math.min(...lats),
    east: Math.max(...lngs),
    west: Math.min(...lngs),
  }
}
