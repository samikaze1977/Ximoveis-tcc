/**
 * Procura de panorama do Street View, a mesma no cadastro e na página do
 * anúncio: o ponto que o cadastro diz ter Street View é o mesmo que a página
 * do anúncio vai conseguir mostrar.
 */

/** Raios de busca, em metros: primeiro bem perto do imóvel, depois um pouco mais longe. */
export const STREET_VIEW_RADII = [50, 150]

/**
 * Raio para "levar o pino ao Street View mais próximo": maior, porque só roda
 * quando não há nada nos raios acima, e a pessoa confere o ponto antes de confirmar.
 */
export const NEAREST_STREET_VIEW_RADIUS = 500

/**
 * O panorama ao ar livre mais próximo de `location`, tentando cada raio em
 * ordem. Devolve `data.location` ({ pano, latLng }) ou null quando não há
 * Street View por perto. Outros erros do Google (chave recusada...) sobem.
 *
 * `library` é o resultado de loadGoogleLibrary('streetView').
 */
export async function findPanorama(library, location, radii = STREET_VIEW_RADII) {
  const { StreetViewService, StreetViewPreference, StreetViewSource, StreetViewStatus } = library
  const service = new StreetViewService()
  // Só o carro do Google, na rua: com OUTDOOR sozinho entravam fotos enviadas
  // por empresas e usuários (o interior do MASP na Av. Paulista, por exemplo).
  // Várias fontes valem como interseção. Versões antigas da API não têm GOOGLE.
  const sources = StreetViewSource.GOOGLE
    ? [StreetViewSource.GOOGLE, StreetViewSource.OUTDOOR]
    : [StreetViewSource.OUTDOOR]

  for (const radius of radii) {
    try {
      const { data } = await service.getPanorama({
        location,
        radius,
        preference: StreetViewPreference.NEAREST,
        sources,
      })

      if (data?.location) return data.location
    } catch (error) {
      // "Nenhum panorama neste raio" não é erro: tenta o próximo raio.
      if (error?.code !== StreetViewStatus.ZERO_RESULTS) throw error
    }
  }

  return null
}
