import styles from './MapMarkers.module.css'

/**
 * Os elementos que o Google desenha no mapa: o pino de preço e o círculo do
 * cluster, nas cores da marca. Ficam num módulo à parte porque o mapa os cria
 * fora do React.
 */

export function createPriceElement(label) {
  const element = document.createElement('div')

  element.className = styles.pin
  element.textContent = label || '•'

  return element
}

export function createClusterElement(count) {
  const element = document.createElement('div')

  element.className = count > 99 ? `${styles.cluster} ${styles.clusterLarge}` : styles.cluster
  element.textContent = String(count)

  return element
}

export function setPinActive(element, active) {
  element.classList.toggle(styles.pinActive, active)
}
