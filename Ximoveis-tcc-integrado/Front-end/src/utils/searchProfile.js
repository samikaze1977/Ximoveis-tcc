/**
 * Recomendações do mapa: o "perfil de interesse" da pessoa, montado só com o
 * que ela fez neste navegador (buscas e anúncios abertos), e a localização
 * aproximada quando ela autoriza. Nada disso vai para o servidor.
 *
 * Com o perfil o mapa:
 * - ordena os imóveis recomendados (os mais parecidos com o interesse primeiro);
 * - sugere pesquisas prontas, a partir dos imóveis que existem de verdade.
 *
 * Cada evento pesa menos com o tempo (meia-vida de 14 dias): o que a pessoa
 * procurou ontem conta mais que o do mês passado.
 */

export const HISTORY_MAX = 30
export const HALF_LIFE_DAYS = 14

/** Abrir um anúncio mostra mais interesse que digitar uma busca. */
const VIEW_WEIGHT = 1.5

/** A partir daqui de distância a proximidade não soma mais nada. */
const NEAR_KM = 30

const DAY = 86_400_000

const TYPE_PLURAL = {
  House: 'Casas',
  Apartment: 'Apartamentos',
  Land: 'Terrenos',
  Commercial: 'Imóveis comerciais',
  Rural: 'Imóveis rurais',
  Other: 'Imóveis',
}

const TYPE_SINGULAR = {
  House: 'Casa',
  Apartment: 'Apartamento',
  Land: 'Terreno',
  Commercial: 'Imóvel comercial',
  Rural: 'Imóvel rural',
  Other: 'Imóvel',
}

/** Sem acento e sem caixa: "São Paulo" e "sao paulo" são o mesmo lugar. */
export function normalizePlace(text) {
  return String(text ?? '')
    .normalize('NFD')
    .replace(/[̀-ͯ]/g, '')
    .toLowerCase()
    .trim()
}

/** "Valinhos, SP" → "Valinhos". */
export function cityOf(location) {
  return String(location ?? '').split(',')[0].trim()
}

/** Acrescenta um evento ao histórico (o mais novo primeiro), sem repetir o último e com teto. */
export function addEvent(history, event, now = Date.now()) {
  const list = Array.isArray(history) ? history : []
  const entry = { ...event, at: now }
  const same = { ...(list[0] ?? {}) }

  delete same.at

  if (list[0] && JSON.stringify(same) === JSON.stringify(event)) {
    return [{ ...list[0], at: now }, ...list.slice(1)]
  }

  return [entry, ...list].slice(0, HISTORY_MAX)
}

function bump(map, key, weight) {
  if (!key) return
  map.set(key, (map.get(key) ?? 0) + weight)
}

/**
 * O perfil de interesse: quanto pesa cada cidade, tipo, aba e número de
 * quartos, e os preços vistos. Histórico vazio → perfil vazio (total 0).
 */
export function buildProfile(history, now = Date.now()) {
  const profile = { places: new Map(), types: new Map(), tabs: new Map(), rooms: new Map(), prices: [], total: 0 }

  ;(Array.isArray(history) ? history : []).forEach((event) => {
    const age = Math.max(0, (now - Number(event.at ?? now)) / DAY)
    const weight = 0.5 ** (age / HALF_LIFE_DAYS) * (event.kind === 'view' ? VIEW_WEIGHT : 1)

    if (event.kind === 'ai') {
      // o texto livre não tem campos: só conta como interesse geral
      profile.total += weight * 0.5
      return
    }

    bump(profile.places, normalizePlace(event.kind === 'view' ? event.city : event.q), weight)
    bump(profile.types, event.property_type, weight)
    bump(profile.tabs, event.tab, weight)
    bump(profile.rooms, event.rooms ? String(event.rooms) : '', weight)
    if (Number(event.price) > 0) profile.prices.push({ price: Number(event.price), weight })
    profile.total += weight
  })

  return profile
}

/** Peso relativo (0 a 1) da chave no mapa do perfil. */
function share(map, key) {
  if (!key || map.size === 0) return 0

  const max = Math.max(...map.values())

  return max > 0 ? (map.get(key) ?? 0) / max : 0
}

/** O preço "típico" do interesse (média ponderada no log), ou null. */
function typicalPrice(prices) {
  const weight = prices.reduce((sum, item) => sum + item.weight, 0)

  if (!weight) return null

  return Math.exp(prices.reduce((sum, item) => sum + Math.log(item.price) * item.weight, 0) / weight)
}

/** Distância em km entre dois pontos {lat, lng}. */
export function distanceKm(a, b) {
  const rad = (value) => (value * Math.PI) / 180
  const dLat = rad(b.lat - a.lat)
  const dLng = rad(b.lng - a.lng)
  const h = Math.sin(dLat / 2) ** 2 + Math.cos(rad(a.lat)) * Math.cos(rad(b.lat)) * Math.sin(dLng / 2) ** 2

  return 6371 * 2 * Math.asin(Math.sqrt(h))
}

function nearness(point, origin) {
  if (!origin || !point) return 0

  return Math.max(0, 1 - distanceKm(origin, { lat: Number(point.lat), lng: Number(point.lng) }) / NEAR_KM)
}

/**
 * Quanto o imóvel combina com o perfil: lugar (3), tipo (2), preço (1,5),
 * quartos (1) e proximidade da pessoa (2).
 */
export function scoreListing(item, profile, { origin = null, point = null, typical = typicalPrice(profile.prices) } = {}) {
  const place = share(profile.places, normalizePlace(cityOf(item.location)))
    || share(profile.places, normalizePlace(item.neighborhood))
  let score = place * 3 + share(profile.types, item.property_type) * 2

  if (typical && Number(item.price) > 0) {
    score += Math.max(0, 1 - Math.abs(Math.log(Number(item.price) / typical))) * 1.5
  }

  if (profile.rooms.size) {
    const wanted = Number([...profile.rooms.entries()].sort((a, b) => b[1] - a[1])[0][0])
    if (Number(item.bedrooms) >= wanted) score += 1
  }

  return score + nearness(point, origin) * 2
}

/** Há algo para personalizar (histórico ou localização)? */
export function isPersonal(profile, origin) {
  return profile.total > 0 || Boolean(origin)
}

/**
 * Os recomendados na ordem do interesse. Sem histórico nem localização fica a
 * ordem original (os mais recentes). Empate mantém a ordem original.
 */
export function rankRecommendations(items, profile, { origin = null, pointsById = null } = {}) {
  if (!isPersonal(profile, origin)) return items

  const typical = typicalPrice(profile.prices)

  return items
    .map((item, index) => ({
      item,
      index,
      score: scoreListing(item, profile, { origin, point: pointsById?.get(item.id) ?? null, typical }),
    }))
    .sort((a, b) => b.score - a.score || a.index - b.index)
    .map(({ item }) => item)
}

/**
 * Pesquisas prontas, montadas com os imóveis que existem (nenhuma sugestão
 * leva a uma lista vazia): cada grupo cidade + tipo vira uma sugestão, e o
 * perfil e a proximidade decidem a ordem. A última busca da pessoa abre a
 * lista, e duas sugestões de IA fecham.
 *
 * @return list<{ id, label, kind: 'normal'|'ai', tab?, filters?, text? }>
 */
export function suggestSearches(items, profile, { tab = 'comprar', origin = null, pointsById = null, history = [], limit = 4 } = {}) {
  const groups = new Map()

  items.forEach((item) => {
    const city = cityOf(item.location)
    if (!city || !TYPE_PLURAL[item.property_type]) return

    const key = `${normalizePlace(city)}|${item.property_type}`
    const group = groups.get(key) ?? { city, type: item.property_type, count: 0, near: 0 }

    group.count += 1
    group.near = Math.max(group.near, nearness(pointsById?.get(item.id), origin))
    groups.set(key, group)
  })

  const ranked = [...groups.values()]
    .map((group) => ({
      ...group,
      score:
        Math.log(1 + group.count) +
        share(profile.places, normalizePlace(group.city)) * 3 +
        share(profile.types, group.type) * 2 +
        group.near * 2,
    }))
    .sort((a, b) => b.score - a.score || b.count - a.count)

  const deal = tab === 'alugar' ? 'para alugar' : 'à venda'
  const suggestions = []

  const last = (Array.isArray(history) ? history : []).find((event) => event.kind === 'search' && event.q)
  if (last) {
    suggestions.push({
      id: `last:${normalizePlace(last.q)}`,
      label: `Continuar: ${last.q}`,
      kind: 'normal',
      tab: last.tab === 'alugar' ? 'alugar' : 'comprar',
      filters: { q: last.q, property_type: last.property_type ?? '', rooms: last.rooms ?? '', price: last.price ?? '' },
    })
  }

  ranked.slice(0, limit).forEach((group) => {
    suggestions.push({
      id: `n:${normalizePlace(group.city)}:${group.type}`,
      label: `${TYPE_PLURAL[group.type]} ${deal} em ${group.city}`,
      kind: 'normal',
      tab,
      filters: { q: group.city, property_type: group.type, rooms: '', price: '' },
    })
  })

  const top = ranked[0]
  if (top) {
    const thing = TYPE_SINGULAR[top.type]
    suggestions.push(
      { id: 'ai:pool', label: `${thing} com piscina em ${top.city}`, kind: 'ai', text: `${thing} com piscina em ${top.city}` },
      {
        id: 'ai:school',
        label: `${thing} ${deal} perto de escola em ${top.city}`,
        kind: 'ai',
        text: `${thing} ${deal} perto de escola em ${top.city}`,
      },
    )
  }

  // sem repetir a mesma busca (a "Continuar" pode coincidir com um grupo)
  const seen = new Set()

  return suggestions.filter((suggestion) => {
    const signature = normalizePlace(suggestion.label.replace(/^Continuar: /, ''))
    if (seen.has(signature)) return false
    seen.add(signature)
    return true
  })
}

/** A posição arredondada (~1 km): o suficiente para "perto de você", sem guardar o endereço. */
export function approximate({ lat, lng }) {
  return { lat: Math.round(lat * 100) / 100, lng: Math.round(lng * 100) / 100 }
}
