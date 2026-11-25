import { useState } from 'react'
import { useAuth } from '../../context/AuthContext'
import { cancelAccountDeletion, confirmAccountDeletion, requestAccountDeletionCode } from '../../services/userService'
import { ApiError } from '../../services/api'
import { normalizeCode } from '../../utils/emailVerification'
import styles from './AccountDeletion.module.css'

function formatDate(value) {
  const date = new Date(value)
  return Number.isNaN(date.getTime()) ? '' : date.toLocaleDateString('pt-BR')
}

/**
 * "Excluir minha conta", no Perfil. Duas etapas, como na API: o código vai
 * para o e-mail e, com ele (e a senha, se a conta tiver), a exclusão fica
 * agendada para 7 dias depois. Nesse prazo os anúncios saem do ar e a pessoa
 * pode cancelar por aqui mesmo.
 */
export default function AccountDeletion() {
  const { user, accessToken, updateUser } = useAuth()
  // 'idle' | 'explain' | 'code'
  const [step, setStep] = useState('idle')
  const [code, setCode] = useState('')
  const [password, setPassword] = useState('')
  const [passwordRequired, setPasswordRequired] = useState(Boolean(user?.has_password))
  const [busy, setBusy] = useState(false)
  const [message, setMessage] = useState({ kind: '', text: '' })

  if (!user) return null

  async function run(action) {
    setBusy(true)
    setMessage({ kind: '', text: '' })

    try {
      await action()
    } catch (caught) {
      setMessage({
        kind: 'error',
        text: caught instanceof ApiError ? caught.message : 'Não foi possível concluir agora. Tente de novo.',
      })
    } finally {
      setBusy(false)
    }
  }

  const sendCode = () =>
    run(async () => {
      const response = await requestAccountDeletionCode(accessToken)
      setPasswordRequired(response?.password_required ?? Boolean(user.has_password))
      setStep('code')
      setMessage({ kind: 'ok', text: response?.message ?? 'Enviamos um código para o seu e-mail.' })
    })

  const confirm = (event) => {
    event.preventDefault()
    run(async () => {
      const response = await confirmAccountDeletion({ code, password }, accessToken)
      updateUser(response?.user)
      setStep('idle')
      setCode('')
      setPassword('')
      setMessage({ kind: 'ok', text: response?.message ?? 'Exclusão agendada.' })
    })
  }

  const cancel = () =>
    run(async () => {
      const response = await cancelAccountDeletion(accessToken)
      updateUser(response?.user)
      setMessage({ kind: 'ok', text: response?.message ?? 'Exclusão cancelada.' })
    })

  const feedback = message.text && (
    <p
      className={message.kind === 'error' ? styles.error : styles.ok}
      role={message.kind === 'error' ? 'alert' : 'status'}
    >
      {message.text}
    </p>
  )

  // exclusão já agendada: só o aviso e o botão de desistir
  if (user.deletion_scheduled_for) {
    return (
      <section className={styles.box} aria-labelledby="exclusao-titulo">
        <h2 id="exclusao-titulo" className={styles.title}>
          Exclusão da conta agendada
        </h2>
        <p className={styles.text}>
          Sua conta será excluída em <strong>{formatDate(user.deletion_scheduled_for)}</strong>. Até lá seus
          anúncios ficam fora do ar e você ainda pode desistir.
        </p>
        {feedback}
        <button type="button" className={styles.secondary} disabled={busy} onClick={cancel}>
          {busy ? 'Cancelando...' : 'Cancelar exclusão'}
        </button>
      </section>
    )
  }

  const codeOk = normalizeCode(code).length === 6
  const canConfirm = codeOk && (!passwordRequired || password.length > 0) && !busy

  return (
    <section className={styles.box} aria-labelledby="exclusao-titulo">
      <h2 id="exclusao-titulo" className={styles.title}>
        Excluir minha conta
      </h2>

      {step === 'idle' && (
        <>
          <p className={styles.text}>Apaga sua conta, seus anúncios, fotos e favoritos.</p>
          {feedback}
          <button type="button" className={styles.danger} onClick={() => setStep('explain')}>
            Excluir minha conta
          </button>
        </>
      )}

      {step === 'explain' && (
        <>
          <ul className={styles.list}>
            <li>Enviamos um código para <strong>{user.email}</strong> para confirmar que é você.</li>
            <li>Ao confirmar, seus anúncios saem do ar na hora.</li>
            <li>A conta é apagada de vez em 7 dias. Até lá, dá para cancelar aqui.</li>
          </ul>
          {feedback}
          <div className={styles.actions}>
            <button type="button" className={styles.secondary} disabled={busy} onClick={() => setStep('idle')}>
              Voltar
            </button>
            <button type="button" className={styles.danger} disabled={busy} onClick={sendCode}>
              {busy ? 'Enviando...' : 'Enviar código para meu e-mail'}
            </button>
          </div>
        </>
      )}

      {step === 'code' && (
        <form className={styles.form} onSubmit={confirm}>
          {feedback}
          <label className={styles.field}>
            <span>Código de 6 dígitos</span>
            <input
              inputMode="numeric"
              autoComplete="one-time-code"
              value={code}
              maxLength={7}
              placeholder="000000"
              onChange={(event) => setCode(normalizeCode(event.target.value))}
            />
          </label>

          {passwordRequired && (
            <label className={styles.field}>
              <span>Sua senha</span>
              <input
                type="password"
                autoComplete="current-password"
                value={password}
                onChange={(event) => setPassword(event.target.value)}
              />
            </label>
          )}

          <div className={styles.actions}>
            <button type="button" className={styles.secondary} disabled={busy} onClick={sendCode}>
              Reenviar código
            </button>
            <button type="submit" className={styles.danger} disabled={!canConfirm}>
              {busy ? 'Excluindo...' : 'Confirmar exclusão'}
            </button>
          </div>
          <button type="button" className={styles.link} disabled={busy} onClick={() => setStep('idle')}>
            Desistir
          </button>
        </form>
      )}
    </section>
  )
}
