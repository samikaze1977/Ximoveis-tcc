import { useEffect, useRef } from 'react'
import styles from './ModalOverlay.module.css'

export default function ModalOverlay({ onClose, labelledBy, describedBy, children }) {
  const contentRef = useRef(null)

  useEffect(() => {
    document.body.classList.add('no-scroll')

    function handleKeyDown(event) {
      if (event.key === 'Escape') {
        onClose()
      }
    }

    document.addEventListener('keydown', handleKeyDown)
    contentRef.current?.querySelector('input')?.focus()

    return () => {
      document.body.classList.remove('no-scroll')
      document.removeEventListener('keydown', handleKeyDown)
    }
  }, [onClose])

  return (
    <div className={styles.overlay} onMouseDown={onClose}>
      <div
        ref={contentRef}
        role="dialog"
        aria-modal="true"
        aria-labelledby={labelledBy}
        aria-describedby={describedBy}
        onMouseDown={(event) => event.stopPropagation()}
      >
        {children}
      </div>
    </div>
  )
}
