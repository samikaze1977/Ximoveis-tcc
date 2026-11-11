import { useId, useRef, useState } from 'react'
import { formatFileSize } from '../../utils/fileSize'
import styles from './FileDrop.module.css'

/**
 * Área de arrastar-e-soltar para arquivos, no lugar do seletor nativo.
 *
 * O `<input type="file">` continua no DOM, escondido: é ele que abre o seletor
 * do sistema, que recebe o foco pelo teclado e que o leitor de tela anuncia.
 * A área visível é só a fachada — trocá-la por uma div com onClick tiraria
 * tudo isso.
 *
 * `preview` (URL) mostra a miniatura da imagem escolhida; sem ela, o arquivo
 * aparece como nome e tamanho, que é o que faz sentido para um .glb.
 */
export default function FileDrop({
  accept,
  multiple = false,
  title,
  hint,
  icon,
  file = null,
  preview = '',
  error = '',
  onSelect,
  onClear,
  clearLabel = 'Remover',
  replaceLabel = 'Trocar',
}) {
  const inputId = useId()
  const inputRef = useRef(null)
  const [isDragging, setIsDragging] = useState(false)

  function emit(fileList) {
    const files = Array.from(fileList ?? [])

    if (files.length > 0) onSelect?.(files)
  }

  function handleDrop(event) {
    event.preventDefault()
    setIsDragging(false)
    emit(event.dataTransfer?.files)
  }

  function handleChange(event) {
    // Os arquivos são lidos antes de limpar o input: quem consome pode guardá-los
    // num atualizador de estado, que roda depois deste handler.
    emit(event.target.files)
    // Sem limpar, escolher o mesmo arquivo de novo não dispara o evento.
    event.target.value = ''
  }

  const isFilled = Boolean(preview || file)

  return (
    <div>
      <label
        htmlFor={inputId}
        className={`${styles.dropzone} ${isDragging ? styles.dragging : ''} ${
          isFilled ? styles.filled : ''
        } ${error ? styles.invalid : ''}`}
        onDragOver={(event) => {
          event.preventDefault()
          setIsDragging(true)
        }}
        onDragLeave={() => setIsDragging(false)}
        onDrop={handleDrop}
      >
        <input
          ref={inputRef}
          id={inputId}
          type="file"
          className={styles.input}
          accept={accept}
          multiple={multiple}
          onChange={handleChange}
        />

        {preview ? (
          <span className={styles.preview}>
            <img className={styles.previewImage} src={preview} alt="" />
            <span className={styles.actions}>
              <button
                type="button"
                className={styles.action}
                onClick={(event) => {
                  event.preventDefault()
                  inputRef.current?.click()
                }}
              >
                {replaceLabel}
              </button>
              <button
                type="button"
                className={`${styles.action} ${styles.actionDanger}`}
                onClick={(event) => {
                  event.preventDefault()
                  onClear?.()
                }}
              >
                {clearLabel}
              </button>
            </span>
          </span>
        ) : file ? (
          <span className={styles.fileRow}>
            <span className={styles.iconWrap}>{icon}</span>
            <span className={styles.fileInfo}>
              <span className={styles.fileName}>{file.name}</span>
              <span className={styles.fileMeta}>{formatFileSize(file.size)}</span>
            </span>
            <span className={`${styles.actions} ${styles.actionsInline}`}>
              <button
                type="button"
                className={`${styles.action} ${styles.actionDanger}`}
                onClick={(event) => {
                  event.preventDefault()
                  onClear?.()
                }}
              >
                {clearLabel}
              </button>
            </span>
          </span>
        ) : (
          <>
            <span className={styles.iconWrap}>{icon}</span>
            <p className={styles.title}>{title}</p>
            <p className={styles.hint}>
              <span className={styles.browse}>clique para escolher</span> {hint}
            </p>
          </>
        )}
      </label>

      {error && (
        <p className={styles.error} role="alert">
          {error}
        </p>
      )}
    </div>
  )
}
