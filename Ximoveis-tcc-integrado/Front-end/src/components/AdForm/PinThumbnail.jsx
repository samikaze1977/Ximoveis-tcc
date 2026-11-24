import { useEffect, useRef, useState } from 'react'
import { MapPinIcon } from '../icons/Icons'
import { loadGoogleLibrary } from '../../services/googleMaps'
import styles from './PinThumbnail.module.css'

/**
 * Miniatura do ponto confirmado, para o resumo do anúncio: um mapa pequeno,
 * parado (não se arrasta nem se aproxima), com o pino no centro. É só
 * conferência; se o mapa não carregar (chave recusada, sem internet), some em
 * silêncio e o texto "Confirmado por você" continua dizendo o essencial.
 */
export default function PinThumbnail({ latitude, longitude }) {
  const elementRef = useRef(null)
  const mapRef = useRef(null)
  const [failed, setFailed] = useState(false)

  const lat = Number(latitude)
  const lng = Number(longitude)

  useEffect(() => {
    let active = true

    loadGoogleLibrary('maps')
      .then(({ Map: GoogleMap }) => {
        if (!active || !elementRef.current) return

        if (mapRef.current) {
          mapRef.current.setCenter({ lat, lng })
          return
        }

        mapRef.current = new GoogleMap(elementRef.current, {
          center: { lat, lng },
          zoom: 16,
          disableDefaultUI: true,
          gestureHandling: 'none',
          keyboardShortcuts: false,
          clickableIcons: false,
        })
      })
      .catch(() => {
        if (active) setFailed(true)
      })

    return () => {
      active = false
    }
  }, [lat, lng])

  if (failed) return null

  return (
    <div className={styles.thumb} role="img" aria-label="Mapa com o ponto confirmado">
      <div ref={elementRef} className={styles.map} />
      <span className={styles.pin} aria-hidden="true">
        <MapPinIcon className={styles.pinIcon} />
      </span>
    </div>
  )
}
