import { useState } from 'react'
import { useNavigate } from 'react-router-dom'
import { useAuth } from '../../context/AuthContext'
import { SparkleIcon } from '../icons/Icons'
import styles from './AISearchBox.module.css'

export default function AISearchBox({ onAuthRequired, kind = 'property' }) {
  const [prompt, setPrompt] = useState('')
  const navigate = useNavigate()
  const { isAuthenticated } = useAuth()

  function handleSubmit(event) {
    event.preventDefault()
    if (!isAuthenticated) { onAuthRequired?.(); return }
    if (prompt.trim().length < 3) return
    navigate(`/busca-ia?${new URLSearchParams({ q: prompt.trim(), kind })}`)
  }

  return (
    <form className={styles.box} onSubmit={handleSubmit}>
      <div className={styles.info}>
        <span className={styles.iconBadge}>
          <SparkleIcon className={styles.icon} />
        </span>
        <div className={styles.text}>
          <p className={styles.title}>Busca inteligente com IA</p>
          <p className={styles.description}>
            Ex: &ldquo;Casa com 2 quartos em São Paulo, perto de escola&rdquo;
          </p>
        </div>
      </div>

      <div className={styles.controls}>
        <label className={styles.inputLabel}>
          <span className="visually-hidden">Descreva o imóvel que você procura</span>
          <input
            type="text"
            required
            minLength={3}
            maxLength={2000}
            className={styles.input}
            placeholder="Descreva o que você procura..."
            value={prompt}
            onChange={(event) => setPrompt(event.target.value)}
          />
        </label>
        <button type="submit" className={styles.button}>
          Buscar com IA
        </button>
      </div>
    </form>
  )
}
