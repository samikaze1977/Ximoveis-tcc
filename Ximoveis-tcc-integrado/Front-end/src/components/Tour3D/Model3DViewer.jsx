import { useCallback, useEffect, useRef, useState } from 'react'
import { CloseIcon } from '../icons/Icons'
import styles from './Tour3D.module.css'

/**
 * O visualizador 3D, montado só quando o modal abre. A biblioteca
 * <model-viewer> (com o three.js) e o .glb só são baixados aqui: antes do
 * clique em "Ver em 3D", a página de detalhes não carrega nada de 3D.
 */

const WEBGL_ERROR = 'Seu navegador não consegue mostrar modelos 3D (WebGL indisponível).'
const LOAD_ERROR = 'Não foi possível carregar o modelo 3D.'

/** Promessa única: a biblioteca é baixada uma vez, mesmo abrindo o modal de novo. */
let modelViewerLibrary = null

function loadModelViewer() {
  modelViewerLibrary ??= import('@google/model-viewer')
    .then(({ ModelViewerElement }) => {
      // Sem cache de modelos: ao fechar, o modelo sai da memória junto com o
      // visualizador (o padrão guardaria os últimos 5 abertos).
      ModelViewerElement.modelCacheSize = 0
      // Quando um quadro demora, o model-viewer desenha com menos resolução
      // enquanto o usuário arrasta, e volta à resolução cheia quando o modelo
      // para. O padrão desce até 50% (fica embaçado); 100% fixo deixava o
      // giro travado em modelos pesados. 75% é o meio-termo.
      ModelViewerElement.minimumRenderScale = 0.75
    })
    .catch((error) => {
      // deixa o "Tentar novamente" baixar de novo
      modelViewerLibrary = null
      throw error
    })

  return modelViewerLibrary
}

/** WebGL é o que desenha o 3D no navegador; sem ele nem vale baixar nada. */
function hasWebGL() {
  try {
    const gl = document.createElement('canvas').getContext('webgl2') ?? document.createElement('canvas').getContext('webgl')
    gl?.getExtension('WEBGL_lose_context')?.loseContext()
    return Boolean(gl)
  } catch {
    return false
  }
}

/** Por onde o visualizador começa: sem WebGL, já no erro (e sem baixar nada). */
function initialState() {
  return hasWebGL() ? { status: 'biblioteca', errorMessage: '' } : { status: 'erro', errorMessage: WEBGL_ERROR }
}

export default function Model3DViewer({ url, title, onClose }) {
  // 'biblioteca' → 'modelo' (baixando o .glb) → 'pronto' | 'erro'
  const [{ status, errorMessage }, setState] = useState(initialState)
  const [progress, setProgress] = useState(0)
  const [attempt, setAttempt] = useState(0)

  const viewerRef = useRef(null)
  const closeButtonRef = useRef(null)
  const initialView = useRef(null)

  // O foco começa no X, dentro do modal.
  useEffect(() => {
    closeButtonRef.current?.focus()
  }, [])

  // 1. Baixa a biblioteca (só no primeiro "Ver em 3D" da visita).
  useEffect(() => {
    if (status !== 'biblioteca') return undefined

    let active = true

    loadModelViewer()
      .then(() => active && setState({ status: 'modelo', errorMessage: '' }))
      .catch(() => active && setState({ status: 'erro', errorMessage: LOAD_ERROR }))

    return () => {
      active = false
    }
  }, [status])

  const showViewer = status === 'modelo' || status === 'pronto'

  // 2. Acompanha o download do .glb pelos eventos do <model-viewer>, a partir
  // do momento em que ele aparece. O React 18 não liga eventos de elementos
  // customizados pelas props, por isso o addEventListener.
  useEffect(() => {
    const viewer = viewerRef.current
    if (!viewer) return undefined

    function handleProgress(event) {
      setProgress(event.detail.totalProgress)
    }

    function handleLoad() {
      // a vista inicial, para o botão "Voltar à vista inicial"
      initialView.current = {
        orbit: viewer.getCameraOrbit(),
        target: viewer.getCameraTarget(),
        fieldOfView: viewer.getFieldOfView(),
      }
      setState({ status: 'pronto', errorMessage: '' })
    }

    // arquivo corrompido, falha no download ou o WebGL caiu no meio
    function handleError() {
      setState({ status: 'erro', errorMessage: LOAD_ERROR })
    }

    viewer.addEventListener('progress', handleProgress)
    viewer.addEventListener('load', handleLoad)
    viewer.addEventListener('error', handleError)

    return () => {
      viewer.removeEventListener('progress', handleProgress)
      viewer.removeEventListener('load', handleLoad)
      viewer.removeEventListener('error', handleError)
    }
  }, [showViewer, attempt])

  const resetCamera = useCallback(() => {
    const viewer = viewerRef.current
    const view = initialView.current
    if (!viewer || !view) return

    const { orbit, target, fieldOfView } = view
    viewer.cameraOrbit = `${orbit.theta}rad ${orbit.phi}rad ${orbit.radius}m`
    viewer.cameraTarget = `${target.x}m ${target.y}m ${target.z}m`
    viewer.fieldOfView = `${fieldOfView}deg`
  }, [])

  function retry() {
    setProgress(0)
    setState(initialState())
    // muda a chave do <model-viewer>: um elemento novo baixa o .glb de novo
    setAttempt((value) => value + 1)
  }

  return (
    <div className={styles.dialog}>
      <header className={styles.dialogHeader}>
        <h2 id="tour-3d-title" className={styles.dialogTitle}>
          {title}
        </h2>

        <div className={styles.dialogActions}>
          {status === 'pronto' && (
            <button type="button" className={styles.secondaryButton} onClick={resetCamera} aria-label="Voltar à vista inicial">
              Vista inicial
            </button>
          )}
          <button
            ref={closeButtonRef}
            type="button"
            className={styles.iconButton}
            aria-label="Fechar o tour 3D"
            onClick={onClose}
          >
            <CloseIcon className={styles.icon} />
          </button>
        </div>
      </header>

      <div className={styles.stage}>
        {showViewer && (
          <model-viewer
            key={attempt}
            ref={viewerRef}
            // "class", e não "className": no React 18 um elemento customizado
            // não recebe className como classe, e o visualizador ficava no
            // tamanho padrão de 300 × 150 px, no canto do modal
            class={styles.viewer}
            src={url}
            alt={title}
            camera-controls=""
            // dentro do modal todo gesto gira/aproxima o modelo; a página está travada
            touch-action="none"
            interaction-prompt="none"
            // sem sombra: ela é recalculada a cada movimento da câmera e
            // pesa no giro, sem ajudar a entender o imóvel
            shadow-intensity="0"
            ar=""
            ar-modes="webxr scene-viewer quick-look"
          />
        )}

        {(status === 'biblioteca' || status === 'modelo') && (
          <div className={styles.loading} role="status">
            <p>{status === 'biblioteca' ? 'Preparando o visualizador 3D...' : 'Baixando o modelo 3D...'}</p>
            <div
              className={styles.progress}
              role="progressbar"
              aria-label="Download do modelo 3D"
              aria-valuemin={0}
              aria-valuemax={100}
              aria-valuenow={Math.round(progress * 100)}
            >
              <div className={styles.progressBar} style={{ width: `${Math.round(progress * 100)}%` }} />
            </div>
            <p className={styles.progressValue}>{Math.round(progress * 100)}%</p>
          </div>
        )}

        {status === 'erro' && (
          <div className={styles.loading} role="alert">
            <p>{errorMessage}</p>
            <button type="button" className={styles.primaryButton} onClick={retry}>
              Tentar novamente
            </button>
          </div>
        )}
      </div>

      <p className={styles.hint}>Arraste para girar; use a roda do mouse ou o gesto de pinça para zoom.</p>
    </div>
  )
}
