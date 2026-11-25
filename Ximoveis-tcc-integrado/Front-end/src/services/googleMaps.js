import { importLibrary, setOptions } from '@googlemaps/js-api-loader'

/**
 * Ponto único de carregamento da Maps JavaScript API do Google: o Street View
 * da página de detalhes e o mapa de anúncios usam este módulo.
 *
 * A chave vem de VITE_GOOGLE_MAPS_API_KEY (Front-end/.env). É uma chave só do
 * navegador, diferente da do back-end: tudo o que o Vite empacota fica público,
 * e a proteção dela é a restrição por site (referrer) no Google Cloud.
 */

export const MISSING_KEY_MESSAGE = 'Chave do Google Maps não configurada'

let configured = false
const authFailureListeners = new Set()

/**
 * Carrega uma biblioteca da API ('streetView', 'geometry', 'maps'...). Na
 * primeira chamada configura o carregador; o script do Google é baixado uma
 * vez só, não importa quantas bibliotecas ou componentes peçam.
 */
export function loadGoogleLibrary(name) {
  const key = import.meta.env?.VITE_GOOGLE_MAPS_API_KEY

  if (!key) {
    return Promise.reject(new Error(MISSING_KEY_MESSAGE))
  }

  if (!configured) {
    setOptions({ key, v: 'weekly', language: 'pt-BR', region: 'BR' })
    configured = true
  }

  return importLibrary(name)
}

/**
 * Mensagem para quando o Google recusa a chave (gm_authFailure): quase sempre é
 * a restrição de site da chave, que não inclui o endereço onde o site está
 * aberto. Diz qual endereço liberar, em vez de um "não foi possível" genérico.
 */
export function authFailureMessage() {
  const origin = typeof window === 'undefined' ? '' : window.location.origin

  // O passo a passo da chave é para quem mantém o site: vai pro console (F12).
  // Na tela, só o aviso para o visitante.
  console.warn(
    origin
      ? `O Google recusou a chave do mapa para este endereço. No Google Cloud, em Credenciais > sua chave > Restrições de sites, adicione ${origin}/* (e confira se a Maps JavaScript API está ativada).`
      : 'O Google recusou a chave do mapa. Confira a chave e as restrições de site no Google Cloud.',
  )

  return 'O mapa está indisponível no momento. Tente novamente mais tarde.'
}

export const MISSING_MAP_ID_MESSAGE = 'Map ID do Google Maps não configurado'


/**
 * Map ID dos mapas com marcadores avançados (AdvancedMarkerElement), que só
 * funcionam com um. Vem de VITE_GOOGLE_MAPS_MAP_ID e precisa ser do mesmo
 * projeto do Google Cloud da chave. Em desenvolvimento, sem a variável, usa o
 * "DEMO_MAP_ID" do Google; em produção, a falta dele é erro de configuração.
 */
export function getMapId() {
  const mapId = import.meta.env?.VITE_GOOGLE_MAPS_MAP_ID

  if (mapId) return mapId

  if (import.meta.env?.DEV) {
    console.warn('VITE_GOOGLE_MAPS_MAP_ID vazio: usando DEMO_MAP_ID (só para desenvolvimento).')
    return 'DEMO_MAP_ID'
  }

  throw new Error(MISSING_MAP_ID_MESSAGE)
}

/**
 * Quando a chave é recusada (inválida, ou o site não está na lista de sites
 * permitidos), o Google não rejeita a promessa: ele chama a função global
 * gm_authFailure. Daqui ela avisa quem estiver ouvindo.
 *
 * @returns função para parar de ouvir
 */
export function onGoogleAuthFailure(callback) {
  authFailureListeners.add(callback)

  return () => authFailureListeners.delete(callback)
}

if (typeof window !== 'undefined') {
  window.gm_authFailure = () => authFailureListeners.forEach((callback) => callback())
}
