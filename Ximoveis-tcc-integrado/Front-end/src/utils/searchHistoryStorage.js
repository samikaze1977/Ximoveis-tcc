import { addEvent, approximate } from './searchProfile.js'

/**
 * Onde o histórico de interesse e a localização aproximada ficam: só no
 * navegador da pessoa (localStorage), nunca no servidor. Navegador em modo
 * privativo ou com armazenamento bloqueado lança erro: aí nada é lembrado e
 * as recomendações voltam a ser as mais recentes.
 */

const HISTORY_KEY = 'homelink.searchHistory'
const ORIGIN_KEY = 'homelink.approxLocation'

function read(key, fallback) {
  try {
    const raw = window.localStorage.getItem(key)

    return raw ? JSON.parse(raw) : fallback
  } catch {
    return fallback
  }
}

function write(key, value) {
  try {
    window.localStorage.setItem(key, JSON.stringify(value))
  } catch {
    // sem armazenamento: segue sem lembrar
  }
}

export function loadHistory() {
  const history = read(HISTORY_KEY, [])

  return Array.isArray(history) ? history : []
}

/** Grava um evento (busca, busca com IA ou anúncio aberto) e devolve o histórico novo. */
export function recordEvent(event) {
  const next = addEvent(loadHistory(), event)

  write(HISTORY_KEY, next)

  return next
}

export function loadOrigin() {
  const origin = read(ORIGIN_KEY, null)

  return origin && Number.isFinite(origin.lat) && Number.isFinite(origin.lng) ? origin : null
}

export function saveOrigin(position) {
  const origin = approximate(position)

  write(ORIGIN_KEY, origin)

  return origin
}

/** "Limpar histórico": apaga o histórico e a localização guardada. */
export function clearHistory() {
  try {
    window.localStorage.removeItem(HISTORY_KEY)
    window.localStorage.removeItem(ORIGIN_KEY)
  } catch {
    // nada guardado
  }
}
