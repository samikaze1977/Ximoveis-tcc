import ModalOverlay from '../Modal/ModalOverlay'
import { TrashIcon } from '../icons/Icons'
import styles from './DeleteConfirmDialog.module.css'

export default function DeleteConfirmDialog({ onCancel, onConfirm }) {
  return (
    <ModalOverlay onClose={onCancel} labelledBy="delete-confirm-title">
      <div className={styles.card}>
        <span className={styles.iconWrap}>
          <TrashIcon className={styles.icon} />
        </span>
        <h2 id="delete-confirm-title" className={styles.title}>
          Excluir anúncio?
        </h2>
        <p className={styles.text}>Esta ação não pode ser desfeita. O anúncio será removido permanentemente.</p>
        <div className={styles.actions}>
          <button type="button" className={styles.cancelButton} onClick={onCancel}>
            Cancelar
          </button>
          <button type="button" className={styles.confirmButton} onClick={onConfirm}>
            Excluir
          </button>
        </div>
      </div>
    </ModalOverlay>
  )
}
