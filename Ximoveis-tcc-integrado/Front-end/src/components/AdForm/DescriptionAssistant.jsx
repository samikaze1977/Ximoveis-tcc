import { useRef, useState } from 'react'
import { useAuth } from '../../context/AuthContext'
import { descriptionInput, generateDescription } from '../../services/aiService'
import { SparkleIcon } from '../icons/Icons'
import styles from './DescriptionAssistant.module.css'

/**
 * Descrição do anúncio sugerida pela IA, a partir do que já foi preenchido.
 * A sugestão nunca entra sozinha: a pessoa lê e escolhe usar, gerar outra ou
 * descartar (RNF019, IA validada e editável pelo usuário).
 */
export default function DescriptionAssistant({ values, onChange }) {
  const { accessToken } = useAuth()
  const [busy, setBusy] = useState(false)
  const [error, setError] = useState('')
  const [suggestion, setSuggestion] = useState(null)
  const input = descriptionInput(values)
  const signature = JSON.stringify(input)
  const latest = useRef(signature)
  latest.current = signature

  // por que o botão está parado, dito em vez de só ficar apagado
  const blocked = !accessToken
    ? 'Entre na sua conta para usar a IA.'
    : values.title.trim().length < 3
      ? 'Dê um título ao anúncio para gerar a sugestão.'
      : ''

  async function generate() {
    setBusy(true)
    setError('')
    setSuggestion(null)
    const requested = signature
    try {
      const response = await generateDescription(input, accessToken)
      if (latest.current !== requested) {
        setError('Os dados mudaram durante a geração. Gere uma nova sugestão.')
      } else {
        setSuggestion({ text: response.description, signature: requested })
      }
    } catch (caught) {
      setError(caught.message || 'Não foi possível gerar a descrição.')
    } finally {
      setBusy(false)
    }
  }

  function applySuggestion() {
    onChange({ target: { name: 'description', value: suggestion.text } })
    setSuggestion(null)
  }

  const current = suggestion && suggestion.signature === signature ? suggestion : null
  const hasDescription = String(values.description ?? '').trim() !== ''

  return (
    <section className={styles.assistant} aria-label="Descrição com IA">
      <header className={styles.header}>
        <span className={styles.badge} aria-hidden="true">
          <SparkleIcon className={styles.badgeIcon} />
        </span>
        <div className={styles.heading}>
          <p className={styles.title}>Descrição com IA</p>
          <p className={styles.subtitle}>
            {blocked || 'Usa o tipo, o lugar, os valores e as comodidades que você preencheu. Revise antes de usar.'}
          </p>
        </div>
        {!current && (
          <button type="button" className={styles.generate} onClick={generate} disabled={busy || Boolean(blocked)}>
            {busy ? 'Gerando...' : error ? 'Tentar de novo' : 'Sugerir descrição'}
          </button>
        )}
      </header>

      {busy && (
        <div className={styles.skeleton} role="status" aria-label="Gerando a sugestão">
          <span />
          <span />
          <span />
        </div>
      )}

      {error && !busy && (
        <p className={styles.error} role="alert">
          {error}
        </p>
      )}

      {current && (
        <div className={styles.result} aria-live="polite">
          <p className={styles.resultLabel}>Sugestão</p>
          <p className={styles.resultText}>{current.text}</p>
          <div className={styles.actions}>
            <button type="button" className={styles.primary} onClick={applySuggestion}>
              {hasDescription ? 'Substituir descrição' : 'Usar esta descrição'}
            </button>
            <button type="button" className={styles.secondary} onClick={generate} disabled={busy}>
              Gerar outra
            </button>
            <button type="button" className={styles.ghost} onClick={() => setSuggestion(null)}>
              Descartar
            </button>
          </div>
        </div>
      )}
    </section>
  )
}
