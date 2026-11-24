import { useCallback, useEffect, useRef, useState } from 'react'
import { MapPinIcon } from '../icons/Icons'
import { geocodeAddress } from '../../services/advertisementService'
import { authFailureMessage, loadGoogleLibrary, onGoogleAuthFailure } from '../../services/googleMaps'
import {
  APPROXIMATE_NOTE,
  BRAZIL_CENTER,
  COUNTRY_ZOOM,
  addressKey,
  addressLine,
  addressPayload,
  fromGoogleResults,
  googleQuery,
  isSamePoint,
  parseCoordinates,
  toPin,
  zoomForPrecision,
} from '../../utils/locationPin'
import styles from './LocationPicker.module.css'

/**
 * Passo "Ponto no mapa": o anunciante confere onde o endereço caiu e arrasta o
 * mapa até o pino ficar exatamente sobre o imóvel, como nos aplicativos de
 * entrega. O pino fica parado no centro; quem se move é o mapa.
 *
 * O endereço digitado só dá o ponto de partida (a mesma busca que a API usa ao
 * publicar). O que vale é o ponto confirmado aqui: é ele que posiciona o
 * imóvel no mapa e aponta o Street View para a rua certa.
 *
 * Nada aqui é obrigatório. Sem a chave do Google, ou se o mapa não carregar, o
 * passo avisa e deixa seguir: o imóvel é localizado pelo endereço, como antes.
 */

const PRECISION_NOTE = {
  endereco: 'Encontramos o endereço. Confira se o pino está sobre o imóvel e ajuste se precisar.',
  rua: 'Encontramos a rua, mas não o número. Arraste o mapa até o pino ficar sobre o imóvel.',
  cep: 'Só localizamos a região do CEP. Arraste o mapa até o pino ficar sobre o imóvel.',
  cidade: 'Só localizamos a cidade. Aproxime e arraste o mapa até o pino ficar sobre o imóvel.',
}

/**
 * Onde cada endereço caiu, para "Voltar ao endereço" (e reabrir o passo) não
 * repetirem a busca. Só resultados achados entram: quem não achou pode tentar
 * de novo. Vive na memória da página; mudar qualquer campo do endereço muda a
 * chave e força a busca.
 */
const locatedCache = new Map()
const CACHE_LIMIT = 20

const NOT_FOUND_NOTE = 'Não encontramos este endereço. Aproxime e arraste o mapa até o imóvel.'

/**
 * Plano B para quando o mapa não carrega (chave do Google recusada, sem
 * internet para o Google...): a pessoa abre o Google Maps numa aba, acha o
 * imóvel e cola aqui as coordenadas ou o link. Não usa a chave do site, então
 * funciona mesmo com o mapa indisponível.
 */
function ManualPointEntry({ line, confirmed, onConfirm, onClear }) {
  const [text, setText] = useState('')
  const [message, setMessage] = useState('')

  function submit(event) {
    event.preventDefault()
    event.stopPropagation()

    const pin = parseCoordinates(text)

    if (!pin) {
      setMessage(
        'Não entendi. Cole as coordenadas (ex.: -23.5936, -46.6368) ou o link completo do Google Maps. Elas precisam ficar dentro do Brasil.',
      )
      return
    }

    onConfirm(pin)
    setText('')
    setMessage('')
  }

  const searchUrl = `https://www.google.com/maps/search/?api=1&query=${encodeURIComponent(line || '')}`

  return (
    <div className={styles.manual}>
      <p className={styles.unavailableText}>
        <a className={styles.manualLink} href={searchUrl} target="_blank" rel="noopener noreferrer">
          Abrir o endereço no Google Maps
        </a>
        . Clique com o botão direito sobre o imóvel e clique nos números que aparecem no topo do
        menu: eles são copiados. Cole aqui:
      </p>

      <div className={styles.manualRow}>
        <input
          className={styles.manualInput}
          type="text"
          value={text}
          onChange={(event) => setText(event.target.value)}
          onKeyDown={(event) => event.key === 'Enter' && submit(event)}
          placeholder="-23.5936, -46.6368"
          aria-label="Coordenadas do imóvel ou link do Google Maps"
        />
        <button type="button" className={styles.confirm} onClick={submit}>
          Usar este ponto
        </button>
      </div>

      {message && (
        <p className={styles.warning} role="alert">
          {message}
        </p>
      )}

      {confirmed && (
        <p className={styles.note} role="status">
          Ponto confirmado: {confirmed.lat}, {confirmed.lng}.{' '}
          <button type="button" className={styles.manualLink} onClick={onClear}>
            Desfazer
          </button>
        </p>
      )}
    </div>
  )
}

export default function LocationPicker({ values, savedPoint = null, token, error, onConfirm, onClear }) {
  // 'loading' | 'ready' | 'unavailable'
  const [status, setStatus] = useState('loading')
  const [note, setNote] = useState('')
  const [center, setCenter] = useState(null)
  const [isLocating, setIsLocating] = useState(false)
  // O Google recusou a chave (site não liberado, API desativada...). Guardado
  // também numa ref: a recusa pode chegar antes de o mapa terminar de carregar,
  // e o fim do carregamento não pode sobrescrevê-la com "pronto".
  const [authFailed, setAuthFailed] = useState(false)
  const failedRef = useRef(false)

  const mapElementRef = useRef(null)
  const mapRef = useRef(null)

  const confirmed =
    values.latitude !== '' && values.longitude !== ''
      ? { lat: Number(values.latitude), lng: Number(values.longitude) }
      : null

  // O ponto de partida é decidido uma vez, ao abrir o passo: o confirmado, o
  // que o anúncio já tinha, ou o que a busca pelo endereço devolver.
  const startRef = useRef({ confirmed, savedPoint, values, token })

  /** Pergunta à API onde o endereço cai. Devolve { lat, lng, precision } ou null. */
  const locateAddress = useCallback(async (formValues, accessToken) => {
    const payload = addressPayload(formValues)

    if (!payload.city_name || !payload.city_uf) return { found: null, note: NOT_FOUND_NOTE }

    const key = addressKey(payload)

    if (locatedCache.has(key)) return locatedCache.get(key)

    const remember = (result) => {
      if (locatedCache.size >= CACHE_LIMIT) locatedCache.delete(locatedCache.keys().next().value)

      locatedCache.set(key, result)

      return result
    }

    // O Google acerta o número da casa bem mais que a base da HERE. Se a API de
    // Geocodificação não estiver liberada para a chave (REQUEST_DENIED), ou ele
    // não achar a cidade certa, a busca segue pelo servidor, como antes.
    try {
      const { Geocoder } = await loadGoogleLibrary('geocoding')
      const { results } = await new Geocoder().geocode({ address: googleQuery(payload), region: 'br' })
      const found = fromGoogleResults(results, payload.city_name, payload.postal_code)

      if (found) {
        return remember({
          found,
          note: (PRECISION_NOTE[found.precision] ?? PRECISION_NOTE.rua) + (found.approximate ? APPROXIMATE_NOTE : ''),
        })
      }
    } catch {
      // cai para o servidor
    }

    try {
      const { data } = await geocodeAddress(payload, accessToken)

      return remember({
        found: { lat: Number(data.latitude), lng: Number(data.longitude), precision: data.precision },
        note: (PRECISION_NOTE[data.precision] ?? PRECISION_NOTE.rua) + (data.approximate ? APPROXIMATE_NOTE : ''),
      })
    } catch {
      // 404 (não achou) e 503 (serviço fora) acabam no mesmo lugar: o mapa
      // abre no país inteiro e o ponto é posto à mão.
      return { found: null, note: NOT_FOUND_NOTE }
    }
  }, [])

  useEffect(
    () =>
      onGoogleAuthFailure(() => {
        failedRef.current = true
        setAuthFailed(true)
        setStatus('unavailable')
      }),
    [],
  )

  useEffect(() => {
    let active = true
    let listener = null
    const start = startRef.current

    async function load() {
      try {
        let origin = null
        let firstNote = ''

        if (start.confirmed) {
          origin = { ...start.confirmed, precision: 'endereco' }
          firstNote = 'Este é o ponto que você confirmou. Arraste o mapa se quiser ajustar.'
        } else if (start.savedPoint) {
          origin = {
            lat: start.savedPoint.latitude,
            lng: start.savedPoint.longitude,
            precision: start.savedPoint.precision,
          }
          firstNote = 'Este é o ponto atual do anúncio. Confira se o pino está sobre o imóvel.'
        }

        const [{ Map: GoogleMap }, located] = await Promise.all([
          loadGoogleLibrary('maps'),
          origin ? null : locateAddress(start.values, start.token),
        ])

        if (!active) return

        if (located) {
          origin = located.found
          firstNote = located.note
        }

        const map = new GoogleMap(mapElementRef.current, {
          center: origin ? { lat: origin.lat, lng: origin.lng } : BRAZIL_CENTER,
          zoom: origin ? zoomForPrecision(origin.precision) : COUNTRY_ZOOM,
          maxZoom: 21,
          // um dedo arrasta o mapa: é o gesto que posiciona o pino
          gestureHandling: 'greedy',
          // o satélite ajuda a reconhecer o telhado do imóvel
          mapTypeControl: true,
          streetViewControl: false,
          fullscreenControl: false,
          clickableIcons: false,
        })

        mapRef.current = map

        const readCenter = () => {
          const position = map.getCenter()

          if (position) setCenter({ lat: position.lat(), lng: position.lng() })
        }

        listener = map.addListener('idle', readCenter)
        readCenter()
        setNote(firstNote)
        setStatus(failedRef.current ? 'unavailable' : 'ready')
      } catch {
        if (active) setStatus('unavailable')
      }
    }

    load()

    return () => {
      active = false
      listener?.remove()
      mapRef.current = null
    }
  }, [locateAddress])

  async function recenterOnAddress() {
    setIsLocating(true)

    const { found, note: nextNote } = await locateAddress(values, token)

    setIsLocating(false)
    setNote(nextNote)

    if (found && mapRef.current) {
      mapRef.current.setCenter({ lat: found.lat, lng: found.lng })
      mapRef.current.setZoom(zoomForPrecision(found.precision))
    }
  }

  const pin = center ? toPin(center.lat, center.lng) : null
  const isConfirmedHere = isSamePoint(center, confirmed)
  const line = addressLine(values)

  return (
    <div className={styles.picker}>
      {line && (
        <p className={styles.address}>
          <MapPinIcon className={styles.addressIcon} />
          {line}
        </p>
      )}

      {status === 'unavailable' ? (
        <div className={styles.unavailable} role="status">
          <p className={styles.unavailableTitle}>O mapa não pôde ser carregado agora.</p>
          {authFailed && <p className={styles.unavailableText}>{authFailureMessage()}</p>}

          <p className={styles.unavailableText}>
            Você pode continuar: o imóvel será posicionado no mapa pelo endereço informado. Ou, se
            quiser o ponto exato mesmo assim, informe as coordenadas abaixo.
          </p>

          <ManualPointEntry
            line={line}
            confirmed={confirmed}
            onConfirm={onConfirm}
            onClear={onClear}
          />
        </div>
      ) : (
        <>
          <div className={styles.frame}>
            <div ref={mapElementRef} className={styles.map} />

            {status === 'loading' && (
              <div className={styles.skeleton} role="status" aria-label="Carregando o mapa" />
            )}

            {status === 'ready' && (
              <span className={`${styles.pin} ${isConfirmedHere ? styles.pinConfirmed : ''}`} aria-hidden="true">
                <MapPinIcon className={styles.pinIcon} />
              </span>
            )}
          </div>

          {status === 'ready' && (
            <>
              <p className={styles.note} role="status">
                {isConfirmedHere ? 'Ponto confirmado. Arraste o mapa se quiser ajustar.' : note}
              </p>

              <div className={styles.actions}>
                <button
                  type="button"
                  className={styles.confirm}
                  disabled={!pin || isConfirmedHere}
                  onClick={() => pin && onConfirm(pin)}
                >
                  {isConfirmedHere ? 'Ponto confirmado' : 'Confirmar este ponto'}
                </button>

                <button
                  type="button"
                  className={styles.secondary}
                  disabled={isLocating}
                  onClick={recenterOnAddress}
                >
                  {isLocating ? 'Buscando...' : 'Voltar ao endereço'}
                </button>

                {confirmed && (
                  <button type="button" className={styles.secondary} onClick={onClear}>
                    Desfazer confirmação
                  </button>
                )}
              </div>

              {!pin && center && (
                <p className={styles.warning} role="alert">
                  O pino está fora do Brasil. Arraste o mapa de volta até o imóvel.
                </p>
              )}
            </>
          )}
        </>
      )}

      {error && (
        <p className={styles.warning} role="alert">
          {error}
        </p>
      )}

      <p className={styles.footnote}>
        Sem confirmar, o imóvel é posicionado pelo endereço, e o ponto pode ficar aproximado. O
        endereço exato não aparece no anúncio.
      </p>
    </div>
  )
}
