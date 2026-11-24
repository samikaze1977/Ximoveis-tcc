import { useEffect, useRef, useState } from 'react'
import { googleClientId, googleIdIsMisconfigured, loadGoogleIdentity } from '../../services/googleIdentity'
import styles from './AuthModalCard.module.css'

/**
 * Botão "Continuar com o Google" dos modais de login e cadastro.
 *
 * O botão em si é desenhado pelo Google (é exigência dele, e é o que abre a
 * janela de escolha de conta). Aqui ele é pedido no tema escuro e na largura
 * do formulário, para ficar ao lado do "Entrar" sem destoar do site.
 *
 * Sem GOOGLE_CLIENT_ID no back-end (ou se a API não responder) o componente não
 * mostra nada: o login por e-mail ou CPF segue igual.
 */
export default function GoogleSignInButton({ onCredential, label = 'continue_with', disabled = false }) {
  const containerRef = useRef(null)
  // 'checking' (perguntando à API) | 'on' | 'off' (não configurado ou falhou)
  const [state, setState] = useState('checking')

  // O Google guarda uma função só; a referência mantém a mais recente sem
  // precisar reconfigurar o botão a cada render.
  const callbackRef = useRef(onCredential)

  useEffect(() => {
    callbackRef.current = onCredential
  }, [onCredential])

  useEffect(() => {
    let active = true

    googleClientId()
      .then(async (clientId) => {
        if (!clientId) {
          if (active) setState('off')
          return
        }

        // o botão precisa existir na tela antes de o Google desenhá-lo
        if (active) setState('on')
        const identity = await loadGoogleIdentity()

        // espera o React desenhar o quadro do botão
        await new Promise((resolve) => window.setTimeout(resolve, 0))

        if (!active || !containerRef.current) return

        identity.initialize({
          client_id: clientId,
          callback: (response) => {
            if (response?.credential) callbackRef.current?.(response.credential)
          },
          // escolher a conta é sempre um clique da pessoa, nunca automático
          auto_select: false,
          ux_mode: 'popup',
        })

        identity.renderButton(containerRef.current, {
          type: 'standard',
          theme: 'filled_black',
          size: 'large',
          shape: 'rectangular',
          text: label,
          logo_alignment: 'center',
          locale: 'pt-BR',
          // o botão do Google aceita de 200 a 400 px
          width: Math.max(200, Math.min(400, Math.floor(containerRef.current.offsetWidth))),
        })
      })
      .catch(() => {
        if (active) setState('off')
      })

    return () => {
      active = false
    }
  }, [label])

  // Em desenvolvimento, quem ainda não configurou o Google vê onde o botão vai
  // ficar e o que falta, em vez de uma tela sem nada. Em produção, nada aparece.
  if (state === 'off' && import.meta.env?.DEV) {
    return (
      <div className={styles.googleBlock}>
        <p className={styles.orDivider}>
          <span>ou</span>
        </p>
        <p className={styles.googleOff} role="note">
          {googleIdIsMisconfigured()
            ? 'O GOOGLE_CLIENT_ID do Backend/.env não é um ID de cliente: use o "ID do cliente" (termina em .apps.googleusercontent.com), e não a chave secreta.'
            : 'O botão "Continuar com o Google" ainda não está ligado: falta o GOOGLE_CLIENT_ID no Backend/.env (veja GOOGLE-CONFIGURACAO.md).'}{' '}
          Este aviso só aparece em desenvolvimento.
        </p>

      </div>
    )
  }

  if (state !== 'on') return null



  return (
    <div className={styles.googleBlock}>
      <p className={styles.orDivider}>
        <span>ou</span>
      </p>
      <div
        ref={containerRef}
        className={`${styles.googleButton} ${disabled ? styles.googleButtonDisabled : ''}`}
        aria-busy={disabled}
      />
    </div>
  )
}
