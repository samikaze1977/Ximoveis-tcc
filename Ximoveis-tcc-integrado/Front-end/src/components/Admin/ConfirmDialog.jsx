import ModalOverlay from '../Modal/ModalOverlay'
import { ShieldIcon } from '../icons/Icons'
import styles from '../PropertyDetails/DeleteConfirmDialog.module.css'

/**
 * Confirmação das ações de moderação que tiram algo do ar ou retiram acesso.
 * Mesmo contrato do DeleteConfirmDialog: `isBusy` trava os botões durante a
 * requisição e `error` mantém o diálogo aberto com o motivo da falha.
 */
export default function ConfirmDialog({
  title,
  text,
  confirmLabel,
  busyLabel = 'Salvando...',
  isBusy = false,
  error = '',
  onCancel,
  onConfirm,
  children,
}) {
  return (
    <ModalOverlay onClose={isBusy ? () => {} : onCancel} labelledBy="admin-confirm-title">
      <div className={styles.card}>
        <span className={styles.iconWrap}>
          <ShieldIcon className={styles.icon} />
        </span>
        <h2 id="admin-confirm-title" className={styles.title}>
          {title}
        </h2>
        <p className={styles.text}>{text}</p>

        {children}

        {error && (
          <p className={styles.error} role="alert">
            {error}
          </p>
        )}

        <div className={styles.actions}>
          <button type="button" className={styles.cancelButton} onClick={onCancel} disabled={isBusy}>
            Cancelar
          </button>
          <button type="button" className={styles.confirmButton} onClick={onConfirm} disabled={isBusy}>
            {isBusy ? busyLabel : confirmLabel}
          </button>
        </div>
      </div>
    </ModalOverlay>
  )
}
