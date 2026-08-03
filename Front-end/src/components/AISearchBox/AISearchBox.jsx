import { useState } from 'react'
import { SparkleIcon } from '../icons/Icons'
import styles from './AISearchBox.module.css'

export default function AISearchBox() {
  const [prompt, setPrompt] = useState('')

  function handleSubmit(event) {
    event.preventDefault()
    // TODO: integrar com API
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
            Ex: "Casa com 2 quartos em São Paulo, perto de escola"
          </p>
        </div>
      </div>

      <div className={styles.controls}>
        <label className={styles.inputLabel}>
          <span className="visually-hidden">Descreva o imóvel que você procura</span>
          <input
            type="text"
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
