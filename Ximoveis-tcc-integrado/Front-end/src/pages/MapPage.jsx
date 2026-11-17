import { useCallback, useEffect, useMemo, useRef, useState } from 'react'
import { MarkerClusterer, SuperClusterAlgorithm } from '@googlemaps/markerclusterer'
import MapPreview from '../components/MapPreview/MapPreview'
import { MISSING_KEY_MESSAGE, MISSING_MAP_ID_MESSAGE, getMapId, loadGoogleLibrary, onGoogleAuthFailure } from '../services/googleMaps'
import { fetchMapPoints, fetchMapSummaries } from '../services/mapService'
import { BRAZIL_BOUNDS, createSummaryCache, isSameSpot, validMapPoints } from '../utils/mapPoints'
import styles from './MapPage.module.css'

/**
 * Página "Mapa": um pin em cada imóvel anunciado no Brasil.
 *
 * Para não travar com o país inteiro na tela:
 * 1. a API manda só os pontos (id, lat, lng, preço), sem fotos nem textos;
 * 2. pins próximos viram clusters com o número de imóveis;
 * 3. os dados do card só são buscados no clique, e ficam em cache.
 */

const GENERIC_ERROR = 'Não foi possível carregar o mapa agora.'

/** Zoom máximo do mapa; até ele os pins próximos continuam agrupados. */
const MAX_ZOOM = 21

export default function MapPage() {
  // 'loading' | 'ready' | 'empty' | 'error'
  const [status, setStatus] = useState('loading')
  const [errorMessage, setErrorMessage] = useState('')
  const [selected, setSelected] = useState(null) // pontos da prévia aberta
  const [attempt, setAttempt] = useState(0) // "Tentar de novo" recomeça o carregamento

  const mapElementRef = useRef(null)

  // O cache vive enquanto a página estiver aberta.
  const getSummaries = useMemo(
    () => createSummaryCache(async (ids) => (await fetchMapSummaries(ids))?.data ?? []),
    [],
  )

  const closePreview = useCallback(() => setSelected(null), [])

  useEffect(
    () =>
      onGoogleAuthFailure(() => {
        setErrorMessage(GENERIC_ERROR)
        setStatus('error')
      }),
    [],
  )

  useEffect(() => {
    let active = true
    let clusterer = null

    async function load() {
      setStatus('loading')
      setSelected(null)

      try {
        const mapId = getMapId()

        // Os pontos e a API do Google vêm ao mesmo tempo.
        const [response, { Map: GoogleMap }, { AdvancedMarkerElement }] = await Promise.all([
          fetchMapPoints(),
          loadGoogleLibrary('maps'),
          loadGoogleLibrary('marker'),
        ])

        if (!active) return

        const points = validMapPoints(response?.data ?? [])

        const map = new GoogleMap(mapElementRef.current, {
          mapId,
          center: { lat: -14.2, lng: -51.9 },
          zoom: 4,
          maxZoom: MAX_ZOOM,
          // um dedo arrasta o mapa: a página inteira é o mapa
          gestureHandling: 'greedy',
          mapTypeControl: false,
          streetViewControl: false,
          fullscreenControl: false,
          clickableIcons: false,
        })
        map.fitBounds(BRAZIL_BOUNDS)

        if (points.length === 0) {
          setStatus('empty')
          return
        }

        // Um marcador por imóvel; o ponto fica guardado nele para o clique.
        const pointOf = new WeakMap()
        const markers = points.map((point) => {
          const marker = new AdvancedMarkerElement({
            position: { lat: Number(point.lat), lng: Number(point.lng) },
            gmpClickable: true,
            title: 'Ver prévia do imóvel',
          })
          pointOf.set(marker, point)
          marker.addEventListener('gmp-click', () => setSelected([point]))
          return marker
        })

        clusterer = new MarkerClusterer({
          map,
          markers,
          // Agrupa até o zoom máximo: anúncios no mesmo ponto seguem num
          // cluster (o padrão pararia no zoom 16 e empilharia os pins).
          algorithm: new SuperClusterAlgorithm({ maxZoom: MAX_ZOOM, radius: 60 }),
          onClusterClick: (_event, cluster) => {
            const clusterPoints = cluster.markers.map((marker) => pointOf.get(marker))

            // Cluster que não se separa mais: mostra a lista desses anúncios.
            if (isSameSpot(clusterPoints) || map.getZoom() >= MAX_ZOOM) {
              setSelected(clusterPoints)
              return
            }

            setSelected(null)
            map.fitBounds(cluster.bounds)
          },
        })

        setStatus('ready')
      } catch (error) {
        if (!active) return

        const known = [MISSING_KEY_MESSAGE, MISSING_MAP_ID_MESSAGE].includes(error?.message)
        setErrorMessage(known ? error.message : GENERIC_ERROR)
        setStatus('error')
      }
    }

    load()

    return () => {
      active = false
      // sai da página: tira os marcadores do mapa e solta os eventos
      clusterer?.clearMarkers()
      clusterer?.setMap(null)
    }
  }, [attempt])

  return (
    <section className={styles.page} aria-label="Mapa de imóveis anunciados">
      <div className={styles.mapArea}>
        {/* Com erro, o Google desenha o próprio aviso no mapa; escondido, só o nosso aparece. */}
        <div
          ref={mapElementRef}
          className={`${styles.map} ${status === 'error' ? styles.mapHidden : ''}`}
          aria-hidden={status === 'error' || undefined}
        />

        {status === 'loading' && (
          <div className={styles.overlay} role="status">
            <span className={styles.spinner} aria-hidden="true" />
            Carregando o mapa...
          </div>
        )}

        {status === 'empty' && (
          <div className={styles.notice} role="status">
            Nenhum imóvel com localização ainda.
          </div>
        )}

        {status === 'error' && (
          <div className={styles.overlay} role="alert">
            <p>{errorMessage}</p>
            <button type="button" className={styles.retry} onClick={() => setAttempt((value) => value + 1)}>
              Tentar de novo
            </button>
          </div>
        )}

        {selected && <MapPreview points={selected} getSummaries={getSummaries} onClose={closePreview} />}
      </div>
    </section>
  )
}
