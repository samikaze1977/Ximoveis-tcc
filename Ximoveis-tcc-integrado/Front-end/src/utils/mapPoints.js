/**
 * Regras do mapa que não dependem do Google, separadas da página para serem
 * testadas sem navegador.
 */

/** O Brasil inteiro, do Oiapoque ao Chuí e da Paraíba ao Acre. */
export const BRAZIL_BOUNDS = { north: 5.3, south: -33.8, west: -74.0, east: -34.7 }

/** O mesmo teto da API (MapController::MAX_SUMMARIES). */
export const MAX_SUMMARIES_PER_REQUEST = 50

/**
 * Todos os pontos caem no mesmo lugar? É o caso de um cluster que nunca se
 * separa, por mais que se aproxime: aí o clique mostra a lista. A API já
 * arredonda as coordenadas, então "mesmo lugar" é comparação exata.
 */
export function isSameSpot(points) {
  if (points.length < 2) return false

  const [first] = points

  return points.every((point) => point.lat === first.lat && point.lng === first.lng)
}

/**
 * Latitude e longitude que cabem no globo. Aceita número ou texto numérico
 * (o que vier da API ou de uma carga manual); null, vazio e NaN não passam.
 */
export function isValidCoordinate(lat, lng) {
  if (lat === null || lat === undefined || lat === '' || lng === null || lng === undefined || lng === '') {
    return false
  }

  const latitude = Number(lat)
  const longitude = Number(lng)

  return (
    Number.isFinite(latitude) &&
    Number.isFinite(longitude) &&
    Math.abs(latitude) <= 90 &&
    Math.abs(longitude) <= 180
  )
}

/**
 * Os pontos que podem virar marcador: coordenada válida e fora de (0, 0), a
 * "ilha nula" no oceano que aparece quando a geocodificação zera o endereço.
 * A API já filtra o mesmo; aqui é a segunda barreira, para uma linha ruim não
 * derrubar o mapa inteiro nem plantar um pin no meio do Atlântico.
 */
export function validMapPoints(points) {
  return points.filter(
    (point) => isValidCoordinate(point.lat, point.lng) && !(Number(point.lat) === 0 && Number(point.lng) === 0),
  )
}

/**
 * Cache em memória dos resumos, por id: clicar de novo no mesmo pin não
 * repete a requisição, nem enquanto a primeira ainda está a caminho (guarda-se
 * a promessa, não só o resultado). `fetchMany(ids)` busca na API os que ainda
 * faltam, em lotes de no máximo 50.
 *
 * Um id que a API não devolve (anúncio que saiu do ar) também fica guardado,
 * como null, para não ser pedido outra vez. Se o pedido falhar, os ids saem do
 * cache e a próxima tentativa busca de novo.
 */
export function createSummaryCache(fetchMany) {
  const cache = new Map()

  return async function getSummaries(ids) {
    const missing = ids.filter((id) => !cache.has(id))

    for (let start = 0; start < missing.length; start += MAX_SUMMARIES_PER_REQUEST) {
      const batch = missing.slice(start, start + MAX_SUMMARIES_PER_REQUEST)
      const request = fetchMany(batch).catch((error) => {
        batch.forEach((id) => cache.delete(id))
        throw error
      })

      batch.forEach((id) => {
        const summary = request.then((summaries) => summaries.find((item) => item.id === id) ?? null)

        // quem pediu o id é quem trata a falha; sem isto, um lote com vários
        // ids geraria um "unhandled rejection" por id
        summary.catch(() => {})
        cache.set(id, summary)
      })

      await request
    }

    const results = await Promise.all(ids.map((id) => cache.get(id)))

    return results.filter(Boolean)
  }
}
