import ModalOverlay from '../Modal/ModalOverlay'
import { TrashIcon } from '../icons/Icons'
import styles from './DeleteConfirmDialog.module.css'

/**
 * Confirmação de exclusão de anúncio. `isDeleting` trava os botões enquanto a
 * requisição corre — um segundo clique em "Excluir" dispararia outro DELETE —
 * e `error` mantém o diálogo aberto com o motivo da falha, em vez de fechá-lo
 * como se tivesse dado certo.
 */
export default function DeleteConfirmDialog({
  title,
  isDeleting = false,
  error = '',
  onCancel,
  onConfirm,
}) {
  return (
    <ModalOverlay onClose={onCancel} labelledBy="delete-confirm-title">
      <div className={styles.card}>
        <span className={styles.iconWrap}>
          <TrashIcon className={styles.icon} />
        </span>
        <h2 id="delete-confirm-title" className={styles.title}>
          Excluir anúncio?
        </h2>
        <p className={styles.text}>
          {title ? `“${title}” sai do ar e as fotos são apagadas.` : 'O anúncio sai do ar e as fotos são apagadas.'}{' '}
          Esta ação não pode ser desfeita.
        </p>

        {error && (
          <p className={styles.error} role="alert">
            {error}
          </p>
        )}

        <div className={styles.actions}>
          <button
            type="button"
            className={styles.cancelButton}
            onClick={onCancel}
            disabled={isDeleting}
          >
            Cancelar
          </button>
          <button
            type="button"
            className={styles.confirmButton}
            onClick={onConfirm}
            disabled={isDeleting}
          >
            {isDeleting ? 'Excluindo...' : 'Excluir'}
          </button>
        </div>
      </div>
    </ModalOverlay>
  )
}
