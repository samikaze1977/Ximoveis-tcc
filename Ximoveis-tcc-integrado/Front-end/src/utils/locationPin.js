/**
 * Regras do passo "Ponto no mapa" que não dependem do Google, separadas do
 * componente para serem testadas sem navegador.
 */

import { isValidCoordinate } from './mapPoints.js'

/** Centro do Brasil: onde o mapa abre quando não há endereço para partir. */
export const BRAZIL_CENTER = { lat: -14.2, lng: -51.9 }

/** O Brasil inteiro na tela. */
export const COUNTRY_ZOOM = 4

/**
 * Quanto aproximar o mapa conforme a exatidão do ponto de partida: no endereço
 * dá para ver a casa; na cidade, só o bairro inteiro faz sentido.
 */
const ZOOM_BY_PRECISION = { endereco: 19, rua: 17, cep: 16, cidade: 13 }

export function zoomForPrecision(precision) {
  return ZOOM_BY_PRECISION[precision] ?? 17
}

/** O que o formulário envia para a prévia do endereço (POST /location/geocode). */
export function addressPayload(values) {
  const payload = {}

  for (const field of ['street', 'number', 'neighborhood', 'postal_code', 'city_name', 'city_uf']) {
    const value = String(values[field] ?? '').trim()

    if (value !== '') payload[field] = value
  }

  return payload
}

/** A linha de endereço mostrada acima do mapa, para a pessoa conferir. */
export function addressLine(values) {
  const street = [values.street, values.number].map((part) => String(part ?? '').trim()).filter(Boolean).join(', ')
  const city = [values.city_name, values.city_uf].map((part) => String(part ?? '').trim()).filter(Boolean).join('/')

  return [street, String(values.neighborhood ?? '').trim(), city].filter(Boolean).join(' — ')
}

/** A coluna do banco é decimal(10, 7): 7 casas dão cerca de 1 cm. */
export function roundCoordinate(value) {
  return Math.round(Number(value) * 1e7) / 1e7
}

/**
 * O ponto do mapa como texto pronto para o formulário, ou null se cair fora
 * do Brasil (a API recusaria; os limites são os de GeocodingService).
 */
export function toPin(lat, lng) {
  if (!isValidCoordinate(lat, lng)) return null

  const latitude = roundCoordinate(lat)
  const longitude = roundCoordinate(lng)

  if (latitude < -34 || latitude > 6 || longitude < -74 || longitude > -34) return null

  return { latitude: String(latitude), longitude: String(longitude) }
}

const NUMBER = '(-?\\d+(?:\\.\\d+)?)'

/** Formas em que o Google Maps coloca o ponto num link, da mais exata para a menos. */
const LINK_PATTERNS = [
  // o pino do lugar: ...!3d-23.5936!4d-46.6368
  new RegExp(`!3d${NUMBER}!4d${NUMBER}`),
  // a posição da câmera: .../@-23.5936,-46.6368,17z
  new RegExp(`@${NUMBER},${NUMBER}`),
  // ?q=-23.5936,-46.6368 (também ll=, query=, destination=, viewpoint=)
  new RegExp(`[?&](?:q|ll|query|destination|viewpoint)=${NUMBER},\\s*${NUMBER}`),
]

/**
 * Lê as coordenadas que a pessoa colou: "-23.5936, -46.6368" (o que o Google
 * Maps copia ao clicar com o botão direito), o mesmo com vírgula decimal e
 * ponto e vírgula ("-23,5936; -46,6368"), ou o link completo do Google Maps.
 * Links curtos (maps.app.goo.gl) não dão para ler aqui: o ponto só existe do
 * outro lado do redirecionamento. Devolve o ponto como toPin() (dentro do
 * Brasil) ou null.
 */
export function parseCoordinates(text) {
  let value = String(text ?? '').trim()

  if (!value) return null

  try {
    value = decodeURIComponent(value)
  } catch {
    // texto com "%" solto não é um link codificado: segue como está
  }

  for (const pattern of LINK_PATTERNS) {
    const match = value.match(pattern)

    if (match) return toPin(match[1], match[2])
  }

  // "lat; lng": a vírgula é decimal
  if (value.includes(';')) {
    const [lat, lng, ...rest] = value.split(';').map((part) => part.trim().replace(',', '.'))

    return rest.length === 0 && lat && lng ? toPin(lat, lng) : null
  }

  const pair = value.match(new RegExp(`^${NUMBER}\\s*[,\\s]\\s*${NUMBER}$`))

  return pair ? toPin(pair[1], pair[2]) : null
}

/** O centro do mapa é (com folga de ~1 m) o ponto já confirmado? */
export function isSamePoint(a, b) {
  if (!a || !b) return false

  return Math.abs(Number(a.lat) - Number(b.lat)) < 1e-5 && Math.abs(Number(a.lng) - Number(b.lng)) < 1e-5
}


function plain(text) {
  return String(text ?? '')
    .normalize('NFD')
    .replace(/[\u0300-\u036f]/g, '')
    .toLowerCase()
    .replace(/\s+/g, ' ')
    .trim()
}

/** O endereço como texto de busca para o geocodificador do Google. */
export function googleQuery(payload) {
  const street = [payload.street, payload.number].filter(Boolean).join(', ')
  const city = [payload.city_name, payload.city_uf].filter(Boolean).join(' - ')

  return [street, payload.neighborhood, payload.postal_code, city, 'Brasil'].filter(Boolean).join(', ')
}

/**
 * Lê a resposta do geocodificador do Google ({ results }) e devolve
 * { lat, lng, precision }, ou null quando não serve: sem resultado, ponto fora
 * do Brasil, ou resultado em outra cidade (uma rua homônima no município
 * vizinho). A exatidão segue o que o Google diz ter achado, e "endereco" só
 * vale quando ele chegou ao número (telhado ou interpolação entre números).
 */
export function fromGoogleResults(results, cityName, postalCode = '') {
  const best = Array.isArray(results) ? results[0] : null

  if (!best?.geometry?.location) return null

  const location = best.geometry.location
  const lat = typeof location.lat === 'function' ? location.lat() : location.lat
  const lng = typeof location.lng === 'function' ? location.lng() : location.lng

  if (!toPin(lat, lng)) return null

  const city = plain(cityName)

  if (city && !plain(best.formatted_address).includes(city)) return null

  // Os 5 primeiros dígitos do CEP são a região: com outra região, o resultado é
  // de outra rua de nome parecido. Os 3 últimos mudam ao longo da mesma rua
  // (a Av. Paulista tem um CEP por faixa de números), então não descartam.
  const wanted = String(postalCode ?? '').replace(/\D/g, '')
  const found = String(
    (best.address_components ?? []).find((part) => part.types?.includes('postal_code'))?.long_name ?? '',
  ).replace(/\D/g, '')

  if (wanted.length === 8 && found.length === 8 && wanted.slice(0, 5) !== found.slice(0, 5)) return null

  const types = best.types ?? []
  const locationType = best.geometry.location_type
  let precision = 'rua'

  if (types.includes('street_address') || types.includes('premise') || types.includes('subpremise')) {
    precision = locationType === 'ROOFTOP' || locationType === 'RANGE_INTERPOLATED' ? 'endereco' : 'rua'
  } else if (types.includes('postal_code')) {
    precision = 'cep'
  } else if (types.includes('locality') || types.includes('administrative_area_level_2')) {
    precision = 'cidade'
  }

  // aproximado: o CEP não confirmou o ponto (não foi informado ou veio sem CEP)
  const approximate = !(wanted.length === 8 && found === wanted)

  return { lat, lng, precision, approximate }
}

/** Aviso extra quando o CEP não localizou o ponto e a posição veio só do nome da rua. */
export const APPROXIMATE_NOTE = ' Localização aproximada: não foi possível confirmar pelo CEP.'

/**
 * Chave do endereço para o cache da busca: o mesmo endereço (sem diferença de
 * maiúsculas, acento ou espaço) cai na mesma chave, e qualquer mudança nele cai
 * em outra, o que obriga a nova busca.
 */
export function addressKey(payload) {
  return ['street', 'number', 'neighborhood', 'postal_code', 'city_name', 'city_uf']
    .map((field) => plain(payload[field]).replace(/[^a-z0-9 ]/g, ''))
    .join('|')
}
