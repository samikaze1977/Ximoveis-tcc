/**
 * Regras do Street View que não dependem do Google, separadas do componente
 * para serem testadas sem navegador.
 */

import { isValidCoordinate } from './mapPoints.js'

/** Precisões em que o ponto não é o imóvel: centro do CEP ou da cidade. */
const APPROXIMATE_PRECISIONS = ['cep', 'cidade']

/**
 * Se dá para mostrar o Street View deste anúncio:
 * - 'sem-coordenadas': o anúncio não foi localizado;
 * - 'aproximada': o ponto é só o centro do CEP ou da cidade, e o Street View
 *   mostraria um lugar qualquer;
 * - 'disponivel': endereço ou rua, vale a pena carregar.
 */
export function streetViewAvailability({ latitude, longitude, locationPrecision }) {
  // inclui texto não numérico e valores fora do globo, que virariam NaN no Google
  if (!isValidCoordinate(latitude, longitude)) return 'sem-coordenadas'

  if (APPROXIMATE_PRECISIONS.includes(locationPrecision)) return 'aproximada'

  return 'disponivel'
}

/**
 * O ponto é o meio da rua (o geocodificador achou a rua, mas não o número): o
 * Street View ainda mostra a rua certa, só não garante a frente do imóvel, e a
 * página avisa isso em vez de apresentar a imagem como se fosse do imóvel.
 */
export function isStreetOnly(locationPrecision) {
  return locationPrecision === 'rua'
}

/** Abre o Street View no site do Google Maps, para quando não há panorama aqui. */

export function googleMapsPanoUrl(latitude, longitude) {
  return `https://www.google.com/maps/@?api=1&map_action=pano&viewpoint=${latitude},${longitude}`
}
