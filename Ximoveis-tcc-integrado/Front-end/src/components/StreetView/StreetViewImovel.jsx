import { useEffect, useRef, useState } from 'react'
import { CloseIcon, MapPinIcon } from '../icons/Icons'
import { MISSING_KEY_MESSAGE, authFailureMessage, loadGoogleLibrary, onGoogleAuthFailure } from '../../services/googleMaps'
import { googleMapsPanoUrl, isStreetOnly, streetViewAvailability } from '../../utils/streetView'

import styles from './StreetViewImovel.module.css'

/**
 * Seção "Conheça a rua": o Street View interativo em volta do imóvel.
 *
 * O Google cobra por panorama carregado, então o componente só carrega o
 * Street View quando a seção chega perto da tela, cria o panorama uma única
 * vez e, ao expandir, reaproveita o mesmo panorama (só o tamanho muda).
 */

const GENERIC_ERROR = 'Não foi possível carregar o Street View agora.'
const CAPTION = 'Imagens do Google Street View. Podem estar desatualizadas ou mostrar um ponto próximo ao imóvel.'

/** Precisão "rua": o ponto é o meio da rua, não a frente do imóvel. */
const STREET_ONLY_CAPTION =
  'O anúncio foi localizado só pela rua, sem o número: as imagens mostram a rua, não necessariamente a frente do imóvel.'

/** Raios de busca, em metros: primeiro bem perto do imóvel, depois um pouco mais longe. */
const SEARCH_RADII = [50, 150]

export default function StreetViewImovel({ latitude, longitude, locationPrecision }) {
  const availability = streetViewAvailability({ latitude, longitude, locationPrecision })

  // Sem ponto, ou com ponto impreciso, nem carrega a API do Google.
  if (availability === 'sem-coordenadas') {
    return (
      <Section>
        <Message title="Localização não informada" text="Este anúncio ainda não tem a localização no mapa." />
      </Section>
    )
  }

  if (availability === 'aproximada') {
    return (
      <Section>
        <Message
          title="Localização aproximada"
          text="O endereço deste anúncio foi localizado só pelo CEP ou pela cidade, então o Street View não mostraria a rua do imóvel."
        />
      </Section>
    )
  }

  return (
    <StreetViewPanel
      latitude={Number(latitude)}
      longitude={Number(longitude)}
      streetOnly={isStreetOnly(locationPrecision)}
    />
  )
}

function Section({ sectionRef, children }) {
  return (
    <section ref={sectionRef} className={styles.card} aria-labelledby="street-view-title">
      <h2 id="street-view-title" className={styles.title}>
        <MapPinIcon className={styles.titleIcon} />
        Conheça a rua
      </h2>
      {children}
    </section>
  )
}

function Message({ title, text, children }) {
  return (
    <div className={styles.message}>
      <p className={styles.messageTitle}>{title}</p>
      {text && <p className={styles.messageText}>{text}</p>}
      {children}
    </div>
  )
}

/**
 * Procura o panorama mais próximo, ao ar livre: primeiro num raio de 50 m,
 * depois de 150 m. Devolve null quando não há Street View por perto.
 */
async function findPanorama(library, location) {
  const { StreetViewService, StreetViewPreference, StreetViewSource, StreetViewStatus } = library
  const service = new StreetViewService()

  for (const radius of SEARCH_RADII) {
    try {
      const { data } = await service.getPanorama({
        location,
        radius,
        preference: StreetViewPreference.NEAREST,
        sources: [StreetViewSource.OUTDOOR],
      })

      if (data?.location) return data.location
    } catch (error) {
      // "Nenhum panorama neste raio" não é erro: tenta o próximo raio.
      if (error?.code !== StreetViewStatus.ZERO_RESULTS) throw error
    }
  }

  return null
}

/** Elementos que recebem foco com Tab, para manter o foco dentro do modal. */
function focusableIn(element) {
  return [...element.querySelectorAll('button, a[href], [tabindex]:not([tabindex="-1"])')].filter(
    (item) => !item.disabled && item.offsetParent !== null,
  )
}

function StreetViewPanel({ latitude, longitude, streetOnly = false }) {
  // 'aguardando' (fora da tela) → 'carregando' → 'pronto' | 'sem-cobertura' | 'erro'
  const [status, setStatus] = useState('aguardando')
  const [errorMessage, setErrorMessage] = useState('')
  const [expanded, setExpanded] = useState(false)

  const sectionRef = useRef(null)
  const viewerRef = useRef(null)
  const panoramaElementRef = useRef(null)
  const panoramaRef = useRef(null)
  const expandButtonRef = useRef(null)
  const closeButtonRef = useRef(null)
  const wasExpanded = useRef(false)

  // 1. Espera a seção chegar perto da tela (200 px antes) para começar.
  useEffect(() => {
    const section = sectionRef.current

    if (!('IntersectionObserver' in window)) {
      setStatus('carregando')
      return undefined
    }

    const observer = new IntersectionObserver(
      (entries) => {
        if (entries.some((entry) => entry.isIntersecting)) {
          observer.disconnect()
          setStatus('carregando')
        }
      },
      { rootMargin: '200px' },
    )

    observer.observe(section)

    return () => observer.disconnect()
  }, [])

  // Chave recusada pelo Google (inválida ou site não autorizado).
  useEffect(
    () =>
      onGoogleAuthFailure(() => {
        setErrorMessage(authFailureMessage())
        setStatus('erro')
      }),
    [],
  )

  // 2. Carrega a API, acha o panorama e cria o Street View virado para o imóvel.
  useEffect(() => {
    if (status !== 'carregando') return undefined

    let active = true

    async function load() {
      try {
        const [streetView, geometry] = await Promise.all([
          loadGoogleLibrary('streetView'),
          loadGoogleLibrary('geometry'),
        ])
        const property = { lat: latitude, lng: longitude }
        const found = await findPanorama(streetView, property)

        if (!active) return

        if (!found) {
          setStatus('sem-cobertura')
          return
        }

        // A câmera nasce olhando da posição do panorama para o imóvel.
        const heading = geometry.spherical.computeHeading(found.latLng, property)

        panoramaRef.current = new streetView.StreetViewPanorama(panoramaElementRef.current, {
          pano: found.pano,
          pov: { heading, pitch: 0 },
          zoom: 0,
          // o "Expandir" faz o papel da tela cheia, sem sair da página
          fullscreenControl: false,
          motionTracking: false,
          motionTrackingControl: false,
        })
        setStatus('pronto')
      } catch (error) {
        if (!active) return

        // O motivo real fica no console (F12): o texto da tela é só o resumo.
        console.error('Street View não carregou:', error)

        // REQUEST_DENIED: o Google recusou o pedido (site não liberado para a
        // chave, ou a API não está ativada neste projeto).
        setErrorMessage(
          error?.message === MISSING_KEY_MESSAGE
            ? MISSING_KEY_MESSAGE
            : error?.code === 'REQUEST_DENIED'
              ? authFailureMessage()
              : GENERIC_ERROR,
        )

        setStatus('erro')
      }
    }

    load()

    return () => {
      active = false
    }
  }, [status, latitude, longitude])

  // 3. Modal: trava o scroll, fecha com Esc e devolve o foco ao sair.
  useEffect(() => {
    if (!expanded) {
      if (wasExpanded.current) expandButtonRef.current?.focus()
      return undefined
    }

    wasExpanded.current = true
    document.body.classList.add('no-scroll')
    closeButtonRef.current?.focus()

    function handleKeyDown(event) {
      if (event.key === 'Escape') setExpanded(false)
    }

    document.addEventListener('keydown', handleKeyDown)

    return () => {
      document.body.classList.remove('no-scroll')
      document.removeEventListener('keydown', handleKeyDown)
    }
  }, [expanded])

  // A referência do StreetViewPanorama pede para disparar 'resize' quando a
  // div muda de tamanho; sem isso a imagem pode ficar com o tamanho antigo.
  useEffect(() => {
    const panorama = panoramaRef.current

    if (panorama) window.google?.maps?.event?.trigger(panorama, 'resize')
  }, [expanded])

  // Tab e Shift+Tab circulam dentro do modal enquanto ele está aberto.
  function handleViewerKeyDown(event) {
    if (!expanded || event.key !== 'Tab') return

    const items = focusableIn(viewerRef.current)
    if (items.length === 0) return

    const first = items[0]
    const last = items[items.length - 1]

    if (event.shiftKey && document.activeElement === first) {
      event.preventDefault()
      last.focus()
    } else if (!event.shiftKey && document.activeElement === last) {
      event.preventDefault()
      first.focus()
    }
  }

  const isReady = status === 'pronto'

  return (
    <Section sectionRef={sectionRef}>
      <div className={styles.frame}>
        {expanded && <div className={styles.backdrop} onClick={() => setExpanded(false)} aria-hidden="true" />}

        {/* O mesmo elemento fica no cartão ou vira o modal: só a classe muda, e
            o panorama (com o ponto e o ângulo do usuário) continua o mesmo. */}
        <div
          ref={viewerRef}
          className={`${styles.viewer} ${expanded ? styles.expanded : ''}`}
          role={expanded ? 'dialog' : undefined}
          aria-modal={expanded ? 'true' : undefined}
          aria-label={expanded ? 'Street View ampliado' : undefined}
          onKeyDown={handleViewerKeyDown}
        >
          {/* Com erro, o Google desenha o próprio aviso no panorama; escondido, só o nosso aparece. */}
          <div
            ref={panoramaElementRef}
            className={styles.panorama}
            style={status === 'erro' ? { visibility: 'hidden' } : undefined}
            aria-hidden={status === 'erro' || undefined}
          />

          {isReady &&
            (expanded ? (
              <button
                ref={closeButtonRef}
                type="button"
                className={`${styles.control} ${styles.closeButton}`}
                aria-label="Fechar Street View"
                onClick={() => setExpanded(false)}
              >
                <CloseIcon className={styles.controlIcon} />
              </button>
            ) : (
              <button
                ref={expandButtonRef}
                type="button"
                className={styles.control}
                aria-label="Expandir Street View"
                onClick={() => setExpanded(true)}
              >
                Expandir
              </button>
            ))}
        </div>

        {(status === 'aguardando' || status === 'carregando') && (
          <div className={styles.skeleton} role="status" aria-label="Carregando o Street View" />
        )}

        {status === 'sem-cobertura' && (
          <div className={styles.overlay}>
            <Message title="Street View não disponível para este endereço">
              <a
                className={styles.link}
                href={googleMapsPanoUrl(latitude, longitude)}
                target="_blank"
                rel="noopener noreferrer"
              >
                Ver no Google Maps
              </a>
            </Message>
          </div>
        )}

        {status === 'erro' && (
          <div className={styles.overlay} role="alert">
            <Message title={errorMessage} />
          </div>
        )}
      </div>

      {isReady && <p className={styles.caption}>{streetOnly ? `${STREET_ONLY_CAPTION} ${CAPTION}` : CAPTION}</p>}
    </Section>
  )
}
