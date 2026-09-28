/**
 * Legendas de proximidade de um resultado da busca com IA. A API manda um item
 * por critério ("academia até 10 km", "praia até 1 km") e, em cada um, de onde
 * veio a confirmação de cada anúncio: do mapa ou do texto do anunciante — e a
 * tela não pode apresentar a segunda como verificada.
 */
const SOURCE_TEXT = {
  map: 'confirmado no mapa',
  description: 'segundo o anunciante',
}

function formatRadius(meters) {
  if (!Number.isFinite(meters)) return ''
  return meters >= 1000 ? `até ${(meters / 1000).toLocaleString('pt-BR')} km` : `até ${meters} m`
}

function labelFor(criterion, advertisementId) {
  // Sem resultados o PHP serializa o mapa vazio como lista: [] em vez de {}.
  const sources = criterion?.sources && !Array.isArray(criterion.sources) ? criterion.sources : {}
  const source = SOURCE_TEXT[sources[advertisementId]]

  if (!source) return null

  const radius = formatRadius(Number(criterion.radius))
  return `Perto de ${criterion.label}${radius ? ` (${radius})` : ''} · ${source}`
}

/**
 * Uma legenda por critério que o anúncio atendeu, ex.:
 * ["Perto de academia (até 10 km) · confirmado no mapa", "Perto de praia (até 1 km) · segundo o anunciante"].
 * Aceita também o formato antigo da API, um objeto só.
 */
export function proximityLabels(proximity, advertisementId) {
  const criteria = Array.isArray(proximity) ? proximity : proximity ? [proximity] : []

  return criteria.map((criterion) => labelFor(criterion, advertisementId)).filter(Boolean)
}

/** Critério que a IA entendeu mas a busca não aplicou — dito com todas as letras. */
export function unsupportedText(criterion) {
  return `Não considerado na busca: ${criterion}`
}
