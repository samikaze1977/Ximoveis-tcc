import { useRef, useState } from 'react'
import { useAuth } from '../../context/AuthContext'
import { descriptionInput, generateDescription } from '../../services/aiService'
import styles from './AdForm.module.css'

export default function DescriptionAssistant({ values, cities, onChange }) {
  const { accessToken } = useAuth()
  const [busy, setBusy] = useState(false)
  const [error, setError] = useState('')
  const [suggestion, setSuggestion] = useState(null)
  const input = descriptionInput(values, cities.find((city) => String(city.id) === String(values.city_id)))
  const signature = JSON.stringify(input)
  const latest = useRef(signature)
  latest.current = signature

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

  return (
    <div className={styles.aiAssistant}>
      <button type="button" className={styles.aiButton} onClick={generate} disabled={busy || !accessToken || values.title.trim().length < 3}>
        {busy ? 'Gerando sugestão...' : 'Sugerir descrição com IA'}
      </button>
      <p>Preencha os dados do anúncio e revise a sugestão antes de usá-la.</p>
      {error && <p role="alert">{error}</p>}
      {suggestion && suggestion.signature === signature && (
        <div aria-live="polite">
          <p>{suggestion.text}</p>
          <button type="button" className={styles.aiButton} onClick={() => {
            onChange({ target: { name: 'description', value: suggestion.text } })
            setSuggestion(null)
          }}>Usar esta descrição</button>{' '}
          <button type="button" className={styles.aiButton} onClick={() => setSuggestion(null)}>Descartar</button>
        </div>
      )}
    </div>
  )
}
