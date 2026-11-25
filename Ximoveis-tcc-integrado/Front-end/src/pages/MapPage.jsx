import { useCallback, useEffect, useMemo, useRef, useState } from 'react'
import { useNavigate, useSearchParams } from 'react-router-dom'
import { MarkerClusterer, SuperClusterAlgorithm } from '@googlemaps/markerclusterer'
import MapPreview from '../components/MapPreview/MapPreview'
import MapResultsIsland from '../components/MapSearch/MapResultsIsland'
import MapSearchPanel from '../components/MapSearch/MapSearchPanel'
import SearchCard from '../components/SearchCard/SearchCard'
import { useDesktop, useKeyboardInset } from '../components/MapSearch/hooks'
import { navigateWithTransition } from '../components/MapSearch/transition'
import { createClusterElement, createPriceElement, setPinActive } from '../components/MapSearch/mapMarkers'
import { useAuth } from '../context/AuthContext'
import { fetchAdvertisements } from '../services/advertisementService'
import { searchWithAI } from '../services/aiService'
import { ApiError } from '../services/api'
import { MISSING_KEY_MESSAGE, MISSING_MAP_ID_MESSAGE, authFailureMessage, getMapId, loadGoogleLibrary, onGoogleAuthFailure } from '../services/googleMaps'
import { fetchMapPoints, fetchMapSummaries } from '../services/mapService'
import { paramsFromFilters } from '../utils/adFilters'
import { toCardProps } from '../utils/listingFormat'
import { BRAZIL_BOUNDS, createSummaryCache, isSameSpot, validMapPoints } from '../utils/mapPoints'
import { buildProfile, isPersonal, rankRecommendations, suggestSearches } from '../utils/searchProfile'
import { clearHistory, loadHistory, loadOrigin, recordEvent, saveOrigin } from '../utils/searchHistoryStorage'
import {
  aiPage,
  appendUnique,
  areaKey,
  boundsOf,
  insideArea,
  isRecommendation,
  listingPage,
  matchPoints,
  normalQuery,
  pinPriceLabel,
  searchFromParams,
  searchKey,
} from '../utils/mapSearch'
import styles from './MapPage.module.css'

/**
 * Página "Mapa" e resultado das buscas da tela inicial.
 *
 * O fundo é o mapa; por cima, o bloco de busca (à esquerda no computador, no
 * topo e embaixo no celular) e, no computador, a "ilha" de imóveis à direita.
 * A busca vive na URL: /mapa?tab=comprar&q=... (normal) ou /mapa?ai=texto.
 * Sem busca nenhuma aparecem os imóveis recomendados, ordenados pelo interesse
 * da pessoa (searchProfile.js). No computador são duas etapas:
 * 1. clicou na busca da tela inicial: o MESMO bloco da tela inicial vai para a
 *    esquerda, o fundo vira mapa e os recomendados aparecem grandes à direita;
 * 2. pesquisou, ou clicou num recomendado (?lista=1): o bloco encolhe para o
 *    formato de pesquisa e a ilha vira a lista com os pinos.
 *
 * O mapa recebe uma lista leve de pontos (GET /map/points) uma vez; cada busca
 * devolve anúncios, que são cruzados com esses pontos pelo id para virar pino.
 */

const GENERIC_ERROR = 'Não foi possível carregar o mapa agora.'

/** Zoom máximo do mapa; até ele os pinos próximos continuam agrupados. */
const MAX_ZOOM = 21

/** Zoom ao levar o mapa até um imóvel escolhido na lista. */
const FOCUS_ZOOM = 15

/** Espaço livre nas bordas ao enquadrar a região: os blocos cobrem parte do mapa. */
const DESKTOP_PADDING = { top: 40, bottom: 40, left: 400, right: 420 }
const INTRO_PADDING = { top: 60, bottom: 60, left: 530, right: 460 }
const MOBILE_PADDING = { top: 115, bottom: 220, left: 44, right: 44 }

/**
 * O mapa já carregado fica guardado entre as páginas: da tela inicial (etapa 1)
 * para /mapa (etapa 2) ele não carrega de novo. O mesmo elemento do Google, com
 * os pontos, os pinos e o enquadramento, muda de lugar na página e continua
 * onde estava. Os cliques chegam à página atual por `handlersRef`.
 */
const mapCache = { ctx: null }

// `key` diz de qual busca é o resultado: o mapa só enquadra o resultado da busca atual
const EMPTY_RESULTS = { key: null, status: 'loading', items: [], total: 0, page: 1, lastPage: 1, notes: [], unsupported: [], error: '' }

export default function MapPage({ onAuthRequired, embedded = null }) {
  const { accessToken, isAuthenticated } = useAuth()
  const navigate = useNavigate()
  const [routeParams, setRouteParams] = useSearchParams()

  // `embedded` = etapa 1 dentro da tela inicial: a busca mora aqui, e não na
  // URL (a página continua sendo "/"). Qualquer pesquisa vai para /mapa.
  const [embeddedTab, setEmbeddedTab] = useState(embedded?.tab ?? 'comprar')

  // a aba trocada na tela inicial enquanto o mapa carregava
  useEffect(() => {
    if (embedded?.tab) setEmbeddedTab(embedded.tab)
  }, [embedded?.tab])
  const params = useMemo(
    () => (embedded ? new URLSearchParams({ tab: embeddedTab }) : routeParams),
    [embedded, embeddedTab, routeParams],
  )
  const setParams = useCallback(
    (next) => {
      if (embedded) navigateWithTransition(navigate, `/mapa?${new URLSearchParams(next).toString()}`)
      else setRouteParams(next)
    },
    [embedded, navigate, setRouteParams],
  )
  const desktop = useDesktop()
  const keyboardInset = useKeyboardInset()

  const search = useMemo(() => searchFromParams(params), [params])
  const key = searchKey(search)

  // A área que a pessoa está olhando no mapa (depois de arrastar ou dar zoom).
  // Vale só para a busca em que foi marcada: buscar outra coisa recomeça do todo.
  const [areaState, setAreaState] = useState({ key: null, area: null })
  const area = areaState.key === key ? areaState.area : null
  // a busca normal pede a área à API; a com IA filtra o que já veio
  const resultsKey = search.mode === 'ai' ? key : `${key}|${areaKey(area)}`
  const focusParam = embedded ? embedded.focus : params.get('focus') ?? ''
  // imóvel escolhido na etapa 1: a etapa 2 abre já nele
  const pickedId = Number(params.get('imovel')) || null
  const recommending = isRecommendation(search)
  // A etapa 1 só existe vindo da busca da tela inicial. Pela opção "Mapa" do
  // menu (/mapa, sem nada) a página já abre na versão menor, a de pesquisa.
  const intro = desktop && recommending && params.get('lista') !== '1' && (Boolean(embedded) || params.has('focus'))

  // interesse da pessoa: só neste navegador (searchHistoryStorage.js)
  const [history, setHistory] = useState(loadHistory)
  const [origin, setOrigin] = useState(loadOrigin)
  const [locating, setLocating] = useState(false)
  const [locationError, setLocationError] = useState('')
  const profile = useMemo(() => buildProfile(history), [history])
  const personal = isPersonal(profile, origin)

  const [mapStatus, setMapStatus] = useState('loading')
  const [errorMessage, setErrorMessage] = useState('')
  const [attempt, setAttempt] = useState(0)
  const [mapReady, setMapReady] = useState(false)
  // o mapa terminou de desenhar (a tela inicial só revela o mapa depois disso)
  const [tilesReady, setTilesReady] = useState(false)
  const [results, setResults] = useState(EMPTY_RESULTS)
  const [loadingMore, setLoadingMore] = useState(false)
  const [highlightedId, setHighlightedId] = useState(null)
  const [scrollToId, setScrollToId] = useState(null)
  const [preview, setPreview] = useState(null) // pontos da prévia (celular)
  // o bonequinho foi solto numa rua: o Street View ocupa o mapa e os painéis saem
  const [streetViewOpen, setStreetViewOpen] = useState(false)

  const mapElementRef = useRef(null)
  // o mapa veio guardado de outra página: aparece direto, sem animação de entrada
  const [reusedMap] = useState(() => Boolean(mapCache.ctx))
  const ctxRef = useRef(null) // { element, map, byId, markers, idOf, clusterer, AdvancedMarkerElement, handlersRef, fittedKey }
  // os cliques do mapa (que pode ter sido criado por outra página) chegam aqui
  const handlersRef = useRef({})
  const desktopRef = useRef(desktop)
  desktopRef.current = desktop
  const introRef = useRef(intro)
  introRef.current = intro

  const getSummaries = useMemo(
    () => createSummaryCache(async (ids) => (await fetchMapSummaries(ids))?.data ?? []),
    [],
  )

  const needsLogin = search.mode === 'ai' && !accessToken

  /* ---------- mapa e pontos (uma vez) ---------- */

  useEffect(
    () =>
      onGoogleAuthFailure(() => {
        setErrorMessage(authFailureMessage())
        setMapStatus('error')
      }),
    [],
  )

  useEffect(() => {
    let active = true

    // "Tentar de novo" descarta o mapa guardado e começa do zero.
    if (attempt > 0) mapCache.ctx = null

    async function load() {
      const cached = mapCache.ctx

      if (cached) {
        // replaceChildren, e não appendChild: um mapa que ficou para trás (troca
        // de página, atualização ao vivo do código) não pode empilhar e esconder este
        mapElementRef.current.replaceChildren(cached.element)
        // quem saiu da página dentro do Street View volta para o mapa
        cached.map.getStreetView().setVisible(false)
        cached.handlersRef = handlersRef
        ctxRef.current = cached
        setTilesReady(true)
        setMapReady(true)
        setMapStatus('ready')
        return
      }

      setMapStatus('loading')
      setMapReady(false)

      try {
        const mapId = getMapId()
        const [response, mapsLibrary, markerLibrary, coreLibrary] = await Promise.all([
          fetchMapPoints(),
          loadGoogleLibrary('maps'),
          loadGoogleLibrary('marker'),
          loadGoogleLibrary('core'),
        ])

        if (!active) return

        const byId = new Map(validMapPoints(response?.data ?? []).map((point) => [point.id, point]))
        const colorScheme = coreLibrary?.ColorScheme?.DARK

        // um elemento só do mapa, fora do React: é ele que muda de página
        const element = document.createElement('div')

        element.style.width = '100%'
        element.style.height = '100%'
        mapElementRef.current.replaceChildren(element)

        const map = new mapsLibrary.Map(element, {
          mapId,
          center: { lat: -14.2, lng: -51.9 },
          zoom: 4,
          maxZoom: MAX_ZOOM,
          // um dedo arrasta o mapa: a página inteira é o mapa
          gestureHandling: 'greedy',
          mapTypeControl: false,
          // o bonequinho do Street View, como no Google Maps
          streetViewControl: true,
          fullscreenControl: false,
          clickableIcons: false,
          zoomControl: true,
          // o mapa escuro combina com o site (só vale com mapa vetorial)
          ...(colorScheme ? { colorScheme } : {}),
        })
        map.fitBounds(BRAZIL_BOUNDS)

        // Arrastar ou dar zoom: a lista passa a ser a da área vista. Os movimentos
        // do próprio sistema (enquadrar a busca, ir até um imóvel) marcam
        // `programmatic` e não contam.
        map.addListener('dragstart', () => {
          ctx.programmatic = false
        })
        map.addListener('idle', () => ctx.handlersRef.current.idle?.())
        map.getStreetView().addListener('visible_changed', () =>
          ctx.handlersRef.current.streetView?.(map.getStreetView().getVisible()),
        )

        const tiles = map.addListener('tilesloaded', () => {
          tiles.remove()
          if (active) setTilesReady(true)
        })

        const idOf = new WeakMap()
        const { AdvancedMarkerElement } = markerLibrary

        const clusterer = new MarkerClusterer({
          map,
          markers: [],
          algorithm: new SuperClusterAlgorithm({ maxZoom: MAX_ZOOM, radius: 70 }),
          renderer: {
            render: ({ count, position }) =>
              new AdvancedMarkerElement({ position, content: createClusterElement(count), zIndex: 1000 + count }),
          },
          onClusterClick: (_event, cluster) => ctx.handlersRef.current.cluster?.(cluster),
        })

        const ctx = {
          element,
          map,
          byId,
          markers: new Map(),
          idOf,
          clusterer,
          AdvancedMarkerElement,
          handlersRef,
          fittedKey: null,
          // o enquadramento inicial no Brasil também é do sistema
          programmatic: true,
        }

        mapCache.ctx = ctx
        ctxRef.current = ctx
        setMapReady(true)
        setMapStatus('ready')
      } catch (error) {
        if (!active) return

        // chave ou Map ID faltando é configuração: o detalhe fica no console
        if ([MISSING_KEY_MESSAGE, MISSING_MAP_ID_MESSAGE].includes(error?.message)) {
          console.warn(`${error.message} (veja o Front-end/.env).`)
        }
        setErrorMessage(GENERIC_ERROR)
        setMapStatus('error')
      }
    }

    load()

    // Saindo da página o mapa não é destruído: fica guardado para a próxima.
    return () => {
      active = false
      ctxRef.current = null
    }
  }, [attempt])

  // Tela inicial: avisa quando mapa e casas estão prontos (ou deu erro), para
  // ela trocar o fundo de uma vez, com a animação, e nunca mostrar o carregamento.
  const readyFiredRef = useRef(false)

  useEffect(() => {
    if (!embedded?.onReady || readyFiredRef.current) return

    const done = mapStatus === 'error' || (mapReady && tilesReady && results.status !== 'loading')

    if (done) {
      readyFiredRef.current = true
      embedded.onReady()
    }
  }, [embedded, mapStatus, mapReady, tilesReady, results.status])

  /* ---------- resultados da busca ---------- */

  // Toda busca feita (daqui ou da tela inicial) entra no histórico de interesse.
  useEffect(() => {
    if (recommending) return

    const event =
      search.mode === 'ai'
        ? { kind: 'ai', text: search.ai }
        : {
            kind: 'search',
            tab: search.tab,
            q: search.filters.q ?? '',
            property_type: search.filters.property_type ?? '',
            rooms: search.filters.rooms ?? '',
          }

    setHistory(recordEvent(event))
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [key])

  // de qual busca (sem a área) é o que está na tela agora
  const shownSearchRef = useRef(null)

  useEffect(() => {
    let active = true
    // Só a área mudou (a pessoa arrastou ou deu zoom): os pinos e a lista atuais
    // ficam na tela até os novos chegarem, e trocam de uma vez. Busca nova recomeça.
    const onlyAreaChanged = shownSearchRef.current === key

    shownSearchRef.current = key

    if (onlyAreaChanged) {
      setResults((current) => ({ ...current, key: resultsKey, refreshing: true }))
    } else {
      setResults({ ...EMPTY_RESULTS, key: resultsKey })
      setHighlightedId(null)
      setPreview(null)
    }

    if (search.mode === 'ai' && !accessToken) return undefined

    const request =
      search.mode === 'ai'
        ? searchWithAI(search.ai, 'property', accessToken, 1).then(aiPage)
        : fetchAdvertisements(normalQuery(search, 1, area), accessToken).then(listingPage)

    request
      .then((page) => {
        if (active) setResults({ ...EMPTY_RESULTS, ...page, key: resultsKey, status: 'ready', page: 1 })
      })
      .catch((caught) => {
        if (!active) return

        // falhou ao atualizar a área: fica o que já estava na tela
        if (onlyAreaChanged) {
          setResults((current) => ({ ...current, refreshing: false }))
          return
        }

        setResults({
          ...EMPTY_RESULTS,
          key: resultsKey,
          status: 'error',
          error: caught instanceof ApiError ? caught.message : 'Não foi possível buscar os imóveis agora.',
        })
      })

    return () => {
      active = false
    }
    // a chave resume a busca (e a área): mudou o texto, um filtro ou a área, a lista recomeça
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [resultsKey, accessToken])

  async function loadMore() {
    const next = results.page + 1

    setLoadingMore(true)

    try {
      const page =
        search.mode === 'ai'
          ? aiPage(await searchWithAI(search.ai, 'property', accessToken, next))
          : listingPage(await fetchAdvertisements(normalQuery(search, next, area), accessToken))

      setResults((current) => ({ ...current, items: appendUnique(current.items, page.items), page: next, lastPage: page.lastPage }))
    } catch {
      // a lista que já está na tela continua; o botão permite tentar de novo
    } finally {
      setLoadingMore(false)
    }
  }

  /* ---------- pinos: um por imóvel da lista ---------- */

  // Grupo de pinos clicado: separa (aproxima) ou, se estão no mesmo lugar, mostra os imóveis.
  const clusterClick = (cluster) => {
    const ctx = ctxRef.current

    if (!ctx) return

    const ids = cluster.markers.map((marker) => ctx.idOf.get(marker))
    const points = ids.map((id) => ctx.byId.get(id)).filter(Boolean)

    if (isSameSpot(points) || ctx.map.getZoom() >= MAX_ZOOM) {
      if (desktopRef.current) {
        setHighlightedId(ids[0])
        setScrollToId(ids[0])
      } else {
        setPreview(points)
      }
      return
    }

    ctx.map.fitBounds(cluster.bounds)
  }

  const pinClickRef = useRef(null)
  // O mapa parou depois de a pessoa mexer: a lista vira a da área (com uma
  // pequena espera, para não buscar a cada passo do zoom).
  const areaTimerRef = useRef(null)
  const mapIdle = () => {
    const ctx = ctxRef.current

    if (!ctx) return
    if (ctx.programmatic) {
      ctx.programmatic = false
      return
    }

    const bounds = ctx.map.getBounds()

    if (!bounds) return

    const ne = bounds.getNorthEast()
    const sw = bounds.getSouthWest()
    const next = { north: ne.lat(), east: ne.lng(), south: sw.lat(), west: sw.lng() }
    const searchKeyNow = key

    window.clearTimeout(areaTimerRef.current)
    areaTimerRef.current = window.setTimeout(() => setAreaState({ key: searchKeyNow, area: next }), 350)
  }

  useEffect(() => () => window.clearTimeout(areaTimerRef.current), [])

  // O bonequinho do Street View fica onde o mapa aparece: no computador, no
  // alto entre os dois painéis (o canto de baixo à direita, padrão do Google,
  // fica embaixo da lista); no celular, no meio da borda direita, acima da folha.
  useEffect(() => {
    const map = ctxRef.current?.map
    const positions = window.google?.maps?.ControlPosition

    if (!mapReady || !map || !positions) return

    map.setOptions({
      streetViewControlOptions: { position: desktop ? positions.TOP_CENTER : positions.RIGHT_CENTER },
    })
  }, [mapReady, desktop])

  /** "Ver todas as regiões": sai da área e volta a enquadrar a busca inteira. */
  function clearArea() {
    if (ctxRef.current) ctxRef.current.fittedKey = null
    setAreaState({ key, area: null })
  }

  handlersRef.current = {
    pin: (id) => pinClickRef.current?.(id),
    cluster: clusterClick,
    idle: mapIdle,
    streetView: setStreetViewOpen,
  }
  pinClickRef.current = (id) => {
    const point = ctxRef.current?.byId.get(id)

    if (desktopRef.current) {
      setHighlightedId(id)
      setScrollToId(id)
    } else if (point) {
      setPreview([point])
    }
  }

  // Com IA a área é filtrada aqui (a API da IA não recebe área); na busca
  // normal a própria API já devolveu só os da área.
  const visibleItems = useMemo(() => {
    if (search.mode !== 'ai' || !area || !mapReady || !ctxRef.current) return results.items

    return results.items.filter((item) => insideArea(ctxRef.current.byId.get(item.id), area))
  }, [search.mode, area, mapReady, results.items])

  const { located, unlocated } = useMemo(() => {
    if (!mapReady || !ctxRef.current) return { located: [], unlocated: [] }

    return matchPoints(visibleItems, ctxRef.current.byId)
  }, [visibleItems, mapReady])

  useEffect(() => {
    const ctx = ctxRef.current

    if (!mapReady || !ctx) return

    const markers = located.map(({ item, point }) => {
      let entry = ctx.markers.get(item.id)

      if (!entry) {
        const element = createPriceElement(pinPriceLabel(point.price))
        const marker = new ctx.AdvancedMarkerElement({
          position: { lat: Number(point.lat), lng: Number(point.lng) },
          content: element,
          gmpClickable: true,
          title: item.title ?? 'Imóvel',
        })

        marker.addEventListener('gmp-click', () => ctx.handlersRef.current.pin?.(item.id))
        ctx.idOf.set(marker, item.id)
        entry = { marker, element }
        ctx.markers.set(item.id, entry)
      }

      return entry.marker
    })

    // troca os pinos num só desenho (sem o passo "mapa vazio" entre o antes e o
    // depois); se o conjunto não mudou, nem redesenha
    const ids = located.map(({ item }) => item.id).join(',')

    if (ctx.shownMarkerIds !== ids) {
      ctx.shownMarkerIds = ids
      ctx.clusterer.clearMarkers(true)
      ctx.clusterer.addMarkers(markers)
    }

    // Abre na região dos resultados uma vez por busca (o "Ver mais" não mexe no mapa).
    // enquadra uma vez por busca; mexer na área não reenquadra (a pessoa está no controle)
    if (results.status === 'ready' && results.key === resultsKey && ctx.fittedKey !== key) {
      ctx.fittedKey = key
      ctx.programmatic = true

      const bounds = boundsOf(located.map(({ point }) => point))

      if (!bounds) {
        ctx.map.fitBounds(BRAZIL_BOUNDS)
      } else if (bounds.north === bounds.south && bounds.east === bounds.west) {
        ctx.map.setCenter({ lat: bounds.north, lng: bounds.east })
        ctx.map.setZoom(FOCUS_ZOOM)
      } else {
        ctx.map.fitBounds(
          bounds,
          !desktopRef.current ? MOBILE_PADDING : introRef.current ? INTRO_PADDING : DESKTOP_PADDING,
        )
      }
    }
  }, [located, mapReady, results.status, results.key, key])

  // O pino do card em destaque fica claro e por cima dos outros.
  useEffect(() => {
    const ctx = ctxRef.current

    if (!ctx) return

    ctx.markers.forEach(({ marker, element }, id) => {
      const active = id === highlightedId

      setPinActive(element, active)
      marker.zIndex = active ? 5000 : null
    })
  }, [highlightedId, located])

  /* ---------- ações ---------- */

  const focusOnMap = useCallback((id) => {
    const ctx = ctxRef.current
    const point = ctx?.byId.get(id)

    setHighlightedId(id)

    if (!ctx || !point) return

    // ir até o imóvel escolhido não troca a lista pela área nova
    ctx.programmatic = true
    ctx.map.panTo({ lat: Number(point.lat), lng: Number(point.lng) })
    if (ctx.map.getZoom() < FOCUS_ZOOM) ctx.map.setZoom(FOCUS_ZOOM)
  }, [])

  function runSearch({ tab, filters, submitted = false }) {
    const next = { tab, ...paramsFromFilters(filters) }

    // Buscar sem texto também é pesquisar: abre a lista inteira. Só trocar a
    // aba no modo explorar continua explorando.
    if (params.get('lista') === '1' || (submitted && Object.keys(paramsFromFilters(filters)).length === 0)) {
      next.lista = '1'
    }

    setParams(next)
  }

  function expand(id = null) {
    const next = new URLSearchParams(params)

    next.set('lista', '1')
    next.delete('focus')
    if (id) next.set('imovel', String(id))
    setParams(next)
  }

  // Chegou com ?imovel=ID (clicou num recomendado da etapa 1): leva o mapa até ele.
  const pickedDoneRef = useRef(false)

  useEffect(() => {
    if (!pickedId || pickedDoneRef.current || !mapReady || results.status !== 'ready') return

    pickedDoneRef.current = true
    focusOnMap(pickedId)
    setScrollToId(pickedId)
  }, [pickedId, mapReady, results.status, focusOnMap])

  function runSuggestion(suggestion) {
    if (suggestion.kind === 'ai') runAiSearch(suggestion.text)
    else setParams({ tab: suggestion.tab, ...paramsFromFilters(suggestion.filters) })
  }

  /** "Usar minha localização": pede ao navegador e guarda só a posição aproximada. */
  function useMyLocation() {
    if (!navigator.geolocation) {
      setLocationError('Este navegador não informa a localização.')
      return
    }

    setLocating(true)
    setLocationError('')
    navigator.geolocation.getCurrentPosition(
      (position) => {
        const approx = saveOrigin({ lat: position.coords.latitude, lng: position.coords.longitude })

        setOrigin(approx)
        setLocating(false)
        ctxRef.current?.map.panTo(approx)
        ctxRef.current?.map.setZoom(11)
      },
      () => {
        setLocating(false)
        setLocationError('Não deu para usar a localização. Confira a permissão do navegador.')
      },
      { enableHighAccuracy: false, timeout: 10000, maximumAge: 600000 },
    )
  }

  function forgetInterest() {
    clearHistory()
    setHistory([])
    setOrigin(null)
  }

  function runAiSearch(text) {
    if (!isAuthenticated) {
      onAuthRequired?.()
      return
    }

    setParams({ ai: text })
  }

  // Recomendados na ordem do interesse; resultado de busca fica na ordem da busca.
  const shownItems = useMemo(
    () =>
      recommending
        ? rankRecommendations(visibleItems, profile, { origin, pointsById: mapReady ? ctxRef.current?.byId : null })
        : visibleItems,
    [recommending, visibleItems, profile, origin, mapReady],
  )

  const cards = useMemo(() => shownItems.map(toCardProps), [shownItems])

  // As sugestões saem do "catálogo": os recomendados da última vez que eles
  // foram carregados (abrindo uma busca direto, valem os resultados dela).
  const [catalog, setCatalog] = useState([])

  useEffect(() => {
    // o catálogo é o todo, não só a área que está na tela
    if (recommending && !area && results.status === 'ready' && results.items.length) setCatalog(results.items)
  }, [recommending, area, results.status, results.items])

  const suggestions = useMemo(() => {
    const base = catalog.length ? catalog : results.status === 'ready' ? results.items : []

    return suggestSearches(base, profile, {
      tab: search.tab,
      origin,
      pointsById: mapReady ? ctxRef.current?.byId : null,
      history,
    })
  }, [catalog, results.status, results.items, profile, search.tab, origin, mapReady, history])

  const suggestionProps = {
    suggestions,
    onSuggestion: runSuggestion,
    personal,
    hasHistory: history.length > 0,
    hasOrigin: Boolean(origin),
    locating,
    locationError,
    onUseLocation: useMyLocation,
    onClearHistory: forgetInterest,
  }

  const title =
    search.mode === 'ai'
      ? 'Resultado da busca com IA'
      : recommending
        ? personal
          ? 'Recomendados para você'
          : 'Imóveis recomendados'
        : 'Imóveis encontrados'

  const subtitle =
    results.status !== 'ready'
      ? search.mode === 'ai'
        ? `“${search.ai}”`
        : ''
      : search.mode === 'ai' && area
        ? `${visibleItems.length} de ${results.total} nesta área do mapa`
        : `${results.total} ${results.total === 1 ? 'imóvel' : 'imóveis'}${
            search.mode === 'ai' ? ` para “${search.ai}”` : search.tab === 'alugar' ? ' para alugar' : ' à venda'
          }${area ? ' nesta área do mapa' : ''}${results.items.length < results.total ? ` · mostrando ${results.items.length}` : ''}${
            results.refreshing ? ' · atualizando...' : ''
          }`

  return (
    <section className={styles.page} aria-label="Mapa de imóveis">
      <div className={styles.mapArea}>
        {/* Com erro, o Google desenha o próprio aviso no mapa; escondido, só o nosso aparece. */}
        <div
          ref={mapElementRef}
          className={`${styles.map} ${reusedMap ? styles.mapReused : ''} ${mapStatus === 'error' ? styles.mapHidden : ''}`}
          aria-hidden={mapStatus === 'error' || undefined}
        />

        {mapStatus === 'loading' && (
          <div className={styles.loading} role="status">
            <span className={styles.spinner} aria-hidden="true" />
            Carregando o mapa...
          </div>
        )}

        {mapStatus === 'error' && (
          <div className={styles.overlay} role="alert">
            <p>{errorMessage}</p>
            <button type="button" className={styles.retry} onClick={() => setAttempt((value) => value + 1)}>
              Tentar de novo
            </button>
          </div>
        )}

        {/* Street View aberto: os painéis saem da frente (sem desmontar, a busca
            digitada continua lá) e o Google mostra a própria seta de voltar. */}
        <div className={streetViewOpen ? styles.overlaysHidden : styles.overlays}>
        {/* etapa 1 na tela inicial: a alça no pé do mapa volta para a tela de antes */}
        {embedded?.revealed && embedded.onHide && (
          <button type="button" className={styles.hideMap} onClick={embedded.onHide}>
            <span className={styles.hideMapBar} aria-hidden="true" />
            <span className={styles.hideMapLabel}>Esconder mapa</span>
          </button>
        )}

        {intro ? (
          // etapa 1: o bloco da tela inicial, no mesmo formato, à esquerda
          <div className={styles.introBlock}>
            <SearchCard
              // na revelação ele nasce de novo com o que foi digitado na tela inicial
              key={embedded?.revealed ? 'shown' : 'hidden'}
              inMap
              initialFilters={embedded?.filters}
              initialTab={search.tab}
              autoFocus={focusParam}
              onAuthRequired={onAuthRequired}
              onTabChange={(tab) => (embedded ? setEmbeddedTab(tab) : setParams({ tab }))}
              suggestionProps={suggestionProps}
            />
          </div>
        ) : (
          <MapSearchPanel
            key={`${desktop ? 'd' : 'm'}:${key}`}
            layout={desktop ? 'desktop' : 'mobile'}
            search={search}
            onSearch={runSearch}
            onAiSearch={runAiSearch}
            keyboardInset={keyboardInset}
            autoFocus={focusParam}
            sheetHidden={Boolean(preview)}
            suggestionProps={suggestionProps}
          />
        )}

        {desktop ? (
          <MapResultsIsland
            title={title}
            subtitle={subtitle}
            status={results.status}
            error={results.error}
            cards={cards}
            notes={results.notes}
            unsupported={results.unsupported}
            unlocatedCount={mapReady ? unlocated.length : 0}
            hasMore={results.page < results.lastPage}
            loadingMore={loadingMore}
            highlightedId={highlightedId}
            scrollToId={scrollToId}
            needsLogin={needsLogin}
            onLogin={onAuthRequired}
            onMore={loadMore}
            onHover={setHighlightedId}
            onFocus={
              intro
                ? (id) => {
                    expand(id)
                    if (!embedded) focusOnMap(id)
                  }
                : focusOnMap
            }
            onOpen={(id) => navigate(`/anuncio/${id}`)}
            intro={intro}
            pinnedId={intro ? scrollToId : null}
            onExpand={expand}
            areaActive={Boolean(area)}
            onClearArea={clearArea}
          />
        ) : (
          <>
            {needsLogin && (
              <button type="button" className={styles.loginNotice} onClick={onAuthRequired}>
                Entre na sua conta para pesquisar com IA
              </button>
            )}
            {results.status === 'error' && (
              <p className={styles.mobileNotice} role="alert">
                {results.error}
              </p>
            )}
            {preview && <MapPreview points={preview} getSummaries={getSummaries} onClose={() => setPreview(null)} />}
          </>
        )}
        </div>
      </div>
    </section>
  )
}
