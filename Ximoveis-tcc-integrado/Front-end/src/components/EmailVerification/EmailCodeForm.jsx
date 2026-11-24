import { useState } from 'react'
import { useAuth } from '../../context/AuthContext'
import { resendVerificationEmail, verifyEmailCode } from '../../services/authService'
import { ApiError } from '../../services/api'
import { CODE_LENGTH, isCompleteCode, normalizeCode } from '../../utils/emailVerification'
import styles from './EmailVerification.module.css'

/**
 * Campo do código de 6 dígitos que chegou no e-mail, com "Verificar" e
 * "Reenviar código". Usado no modal que abre depois do cadastro e no Perfil.
 */
export default function EmailCodeForm({ onVerified }) {
  const { accessToken, updateUser } = useAuth()
  const [code, setCode] = useState('')
  // 'idle' | 'verifying' | 'resending'
  const [busy, setBusy] = useState('idle')
  const [error, setError] = useState('')
  const [info, setInfo] = useState('')

  async function handleVerify(event) {
    event.preventDefault()

    if (busy !== 'idle') return

    setInfo('')

    if (!isCompleteCode(code)) {
      setError(`Digite os ${CODE_LENGTH} números do código.`)
      return
    }

    setBusy('verifying')
    setError('')

    try {
      const response = await verifyEmailCode(accessToken, code)

      // a conta em sessão passa a ter email_verified_at (o Perfil muda na hora)
      updateUser(response?.user)
      onVerified?.()
    } catch (caught) {
      setError(caught instanceof ApiError ? caught.message : 'Não foi possível verificar agora. Tente de novo.')
    } finally {
      setBusy('idle')
    }
  }

  async function handleResend() {
    if (busy !== 'idle') return

    setBusy('resending')
    setError('')
    setInfo('')

    try {
      const response = await resendVerificationEmail(accessToken)

      setCode('')
      setInfo(response?.message || 'Enviamos um novo código.')
    } catch (caught) {
      setError(caught instanceof ApiError ? caught.message : 'Não foi possível enviar o código agora.')
    } finally {
      setBusy('idle')
    }
  }

  return (
    <form className={styles.codeForm} onSubmit={handleVerify} noValidate>
      <label className={styles.codeLabel} htmlFor="email-code">
        Código de {CODE_LENGTH} dígitos
      </label>

      <input
        id="email-code"
        className={`${styles.codeInput} ${error ? styles.codeInputError : ''}`}
        value={code}
        onChange={(event) => {
          setCode(normalizeCode(event.target.value))
          setError('')
        }}
        inputMode="numeric"
        autoComplete="one-time-code"
        maxLength={CODE_LENGTH}
        placeholder="000000"
        aria-invalid={Boolean(error)}
        aria-describedby={error ? 'email-code-message' : undefined}
      />

      {(error || info) && (
        <p
          id="email-code-message"
          className={error ? styles.messageError : styles.message}
          role={error ? 'alert' : 'status'}
        >
          {error || info}
        </p>
      )}

      <div className={styles.codeActions}>
        <button type="submit" className={styles.verify} disabled={busy !== 'idle'}>
          {busy === 'verifying' ? 'Verificando...' : 'Verificar'}
        </button>

        <button type="button" className={styles.resend} onClick={handleResend} disabled={busy !== 'idle'}>
          {busy === 'resending' ? 'Enviando...' : 'Reenviar código'}
        </button>
      </div>
    </form>
  )
}
