import styles from './AuthModalCard.module.css'

export default function FormField({ id, label, icon: Icon, error, ...inputProps }) {
  const errorId = error ? `${id}-error` : undefined

  return (
    <div className={styles.field}>
      <label className={styles.label} htmlFor={id}>
        {label}
      </label>
      <div className={styles.inputWrap}>
        {Icon && <Icon className={styles.inputIcon} />}
        <input
          id={id}
          className={[
            styles.input,
            Icon ? styles.inputWithIcon : '',
            error ? styles.inputError : '',
          ].join(' ')}
          aria-invalid={Boolean(error)}
          aria-describedby={errorId}
          {...inputProps}
        />
      </div>
      {error && (
        <span id={errorId} className={styles.errorText} role="alert">
          {error}
        </span>
      )}
    </div>
  )
}
