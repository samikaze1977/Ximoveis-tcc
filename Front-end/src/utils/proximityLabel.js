/**
 * Legenda de proximidade de um resultado da busca com IA. A API diz, para cada
 * anúncio, de onde veio a confirmação: do mapa (OpenStreetMap) ou do texto do
 * anunciante — e a tela não pode apresentar a segunda como verificada.
 */
const SOURCE_TEXT = {
  map: 'confirmado no mapa',
  description: 'segundo o anunciante',
}

function formatRadius(meters) {
  if (!Number.isFinite(meters)) return ''
  return meters >= 1000 ? `até ${(meters / 1000).toLocaleString('pt-BR')} km` : `até ${meters} m`
}

/** "Perto de praia (até 1 km) · confirmado no mapa", ou null sem proximidade. */
export function proximityLabel(proximity, advertisementId) {
  // Sem resultados o PHP serializa o mapa vazio como lista: [] em vez de {}.
  const sources = proximity?.sources && !Array.isArray(proximity.sources) ? proximity.sources : {}
  const source = SOURCE_TEXT[sources[advertisementId]]

  if (!source) return null

  const radius = formatRadius(Number(proximity.radius))
  return `Perto de ${proximity.label}${radius ? ` (${radius})` : ''} · ${source}`
}
