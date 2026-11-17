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

/** O centro do mapa é (com folga de ~1 m) o ponto já confirmado? */
export function isSamePoint(a, b) {
  if (!a || !b) return false

  return Math.abs(Number(a.lat) - Number(b.lat)) < 1e-5 && Math.abs(Number(a.lng) - Number(b.lng)) < 1e-5
}

