import { useEffect } from 'react'
import { useLocation, useNavigate } from 'react-router-dom'
import { CloseIcon } from '../icons/Icons'
import { VERIFICATION_MESSAGES, verificationResult } from '../../utils/emailVerification'
import styles from './EmailVerification.module.css'

/**
 * Aviso que aparece depois de clicar no link do e-mail de verificação: a API
 * confere o link e devolve a pessoa para o site com `?email_verificado=1` (ou
 * `=0`, se o link não vale). O aviso some sozinho e a marca sai do endereço.
 */
export default function EmailVerifiedNotice() {
  const { pathname, search } = useLocation()
  const navigate = useNavigate()
  const result = verificationResult(search)

  useEffect(() => {
    if (!result) return undefined

    const timer = window.setTimeout(() => navigate(withoutMark(pathname, search), { replace: true }), 9000)

    return () => window.clearTimeout(timer)
  }, [result, pathname, search, navigate])

  if (!result) return null

  return (
    <div
      className={`${styles.notice} ${result === 'ok' ? styles.noticeOk : styles.noticeWarn}`}
      role="status"
    >
      <span>{VERIFICATION_MESSAGES[result]}</span>
      <button
        type="button"
        className={styles.noticeClose}
        onClick={() => navigate(withoutMark(pathname, search), { replace: true })}
        aria-label="Fechar aviso"
      >
        <CloseIcon className={styles.noticeCloseIcon} />
      </button>
    </div>
  )
}

/** O mesmo endereço, sem a marca do resultado (o resto da busca fica). */
function withoutMark(pathname, search) {
  const params = new URLSearchParams(search)

  params.delete('email_verificado')

  const rest = params.toString()

  return `${pathname}${rest ? `?${rest}` : ''}`
}
