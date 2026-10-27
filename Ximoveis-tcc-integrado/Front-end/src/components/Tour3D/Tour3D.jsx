import { lazy, Suspense, useCallback, useState } from 'react'
import { CubeIcon } from '../icons/Icons'
import ModalOverlay from '../Modal/ModalOverlay'
import { formatFileSize } from '../../utils/fileSize'
import styles from './Tour3D.module.css'

/**
 * Card "Tour 3D" da página de detalhes. Fica leve de propósito: até o clique
 * em "Ver em 3D" nada de 3D é baixado. O visualizador (Model3DViewer) e a
 * biblioteca dele vêm em arquivos separados, pedidos só ao abrir o modal.
 *
 * Anúncio sem modelo não mostra nada.
 */

// arquivo separado no build: o código do visualizador também só vem no clique
const Model3DViewer = lazy(() => import('./Model3DViewer'))

export default function Tour3D({ url, size }) {
  const [isOpen, setIsOpen] = useState(false)
  const close = useCallback(() => setIsOpen(false), [])

  if (!url) return null

  const sizeLabel = formatFileSize(size)

  return (
    <section className={styles.card} aria-labelledby="tour-3d-card-title">
      <span className={styles.cardIconWrap} aria-hidden="true">
        <CubeIcon className={styles.cardIcon} />
      </span>

      <div className={styles.cardText}>
        <h2 id="tour-3d-card-title" className={styles.cardTitle}>
          Tour 3D
        </h2>
        <p className={styles.cardHint}>
          Gire e aproxime o modelo do imóvel{sizeLabel && ` · download de ${sizeLabel}`}
        </p>
      </div>

      <button type="button" className={styles.primaryButton} onClick={() => setIsOpen(true)}>
        Ver em 3D
      </button>

      {/* Fechar desmonta o visualizador: o modelo sai da página e da memória. */}
      {isOpen && (
        <ModalOverlay onClose={close} labelledBy="tour-3d-title">
          <Suspense fallback={<div className={styles.dialog} />}>
            <Model3DViewer url={url} title="Tour 3D do imóvel" onClose={close} />
          </Suspense>
        </ModalOverlay>
      )}
    </section>
  )
}
