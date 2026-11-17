import { useCallback, useEffect, useRef, useState } from 'react'
import { MapPinIcon } from '../icons/Icons'
import { geocodeAddress } from '../../services/advertisementService'
import { loadGoogleLibrary, onGoogleAuthFailure } from '../../services/googleMaps'
import {
  BRAZIL_CENTER,
  COUNTRY_ZOOM,
  addressLine,
  addressPayload,
  isSamePoint,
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

const NOT_FOUND_NOTE = 'Não encontramos este endereço. Aproxime e arraste o mapa até o imóvel.'

export default function LocationPicker({ values, savedPoint = null, token, error, onConfirm, onClear }) {
  // 'loading' | 'ready' | 'unavailable'
  const [status, setStatus] = useState('loading')
  const [note, setNote] = useState('')
  const [center, setCenter] = useState(null)
  const [isLocating, setIsLocating] = useState(false)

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

    try {
      const { data } = await geocodeAddress(payload, accessToken)

      return {
        found: { lat: Number(data.latitude), lng: Number(data.longitude), precision: data.precision },
        note: PRECISION_NOTE[data.precision] ?? PRECISION_NOTE.rua,
      }
    } catch {
      // 404 (não achou) e 503 (serviço fora) acabam no mesmo lugar: o mapa
      // abre no país inteiro e o ponto é posto à mão.
      return { found: null, note: NOT_FOUND_NOTE }
    }
  }, [])

  useEffect(() => onGoogleAuthFailure(() => setStatus('unavailable')), [])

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
        setStatus('ready')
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
          <p className={styles.unavailableText}>
            Você pode continuar: o imóvel será posicionado no mapa pelo endereço informado.
          </p>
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
