import styles from './Admin.module.css'

/**
 * Motivo opcional da moderação, enviado ao anunciante junto do aviso no sino.
 * Usado ao mudar a situação do anúncio e ao reprovar pela denúncia.
 */
export default function ReasonField({ value, onChange }) {
  return (
    <label className={styles.reasonField}>
      <span className={styles.fieldLabel}>Motivo para o anunciante (opcional)</span>
      <textarea
        className={styles.reasonInput}
        value={value}
        maxLength={300}
        rows={3}
        placeholder="Ex.: as fotos não são deste imóvel."
        onChange={(event) => onChange(event.target.value)}
      />
    </label>
  )
}
