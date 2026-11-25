import { useCallback, useEffect, useId, useRef, useState } from 'react'
import { useNavigate } from 'react-router-dom'
import { useAuth } from '../../context/AuthContext'
import {
  fetchNotifications,
  markAllNotificationsRead,
  markNotificationRead,
  timeAgo,
} from '../../services/notificationService'
import { BellIcon } from '../icons/Icons'
import styles from './NotificationBell.module.css'

/** De quanto em quanto tempo o sino confere se chegou aviso novo. */
const REFRESH_MS = 60_000

/**
 * O sino do cabeçalho: avisos da moderação sobre os anúncios da pessoa
 * (excluído, recusado, pausado...). O número mostra quantos faltam ler; abrir
 * a lista e clicar num aviso o marca como lido.
 */
export default function NotificationBell() {
  const { accessToken } = useAuth()
  const navigate = useNavigate()
  const [items, setItems] = useState([])
  const [unread, setUnread] = useState(0)
  const [isOpen, setIsOpen] = useState(false)
  const [status, setStatus] = useState('idle') // idle | loading | error
  const containerRef = useRef(null)
  const triggerRef = useRef(null)
  const panelId = useId()

  const load = useCallback(async () => {
    if (!accessToken) return

    try {
      const response = await fetchNotifications(accessToken)

      setItems(response?.data ?? [])
      setUnread(response?.unread_count ?? 0)
      setStatus('idle')
    } catch {
      // sino sem resposta não pode atrapalhar o resto da página
      setStatus('error')
    }
  }, [accessToken])

  // ao entrar, a cada minuto e quando a pessoa volta para a aba
  useEffect(() => {
    load()

    const timer = window.setInterval(load, REFRESH_MS)
    window.addEventListener('focus', load)

    return () => {
      window.clearInterval(timer)
      window.removeEventListener('focus', load)
    }
  }, [load])

  useEffect(() => {
    if (!isOpen) return undefined

    function handlePointerDown(event) {
      if (!containerRef.current?.contains(event.target)) setIsOpen(false)
    }

    function handleKeyDown(event) {
      if (event.key !== 'Escape') return

      setIsOpen(false)
      triggerRef.current?.focus()
    }

    document.addEventListener('mousedown', handlePointerDown)
    document.addEventListener('keydown', handleKeyDown)

    return () => {
      document.removeEventListener('mousedown', handlePointerDown)
      document.removeEventListener('keydown', handleKeyDown)
    }
  }, [isOpen])

  function toggle() {
    const next = !isOpen

    setIsOpen(next)
    if (next) {
      setStatus((current) => (items.length ? current : 'loading'))
      load()
    }
  }

  async function open(item) {
    if (!item.read) {
      setItems((current) => current.map((entry) => (entry.id === item.id ? { ...entry, read: true } : entry)))
      setUnread((count) => Math.max(0, count - 1))
      markNotificationRead(item.id, accessToken).catch(() => {})
    }

    // resultado de uma denúncia: o anúncio é de outra pessoa, então abre a
    // página dele (o aviso só traz o id enquanto ele estiver no ar)
    if (item.data?.kind === 'report_reviewed') {
      if (item.data.advertisement_id) {
        setIsOpen(false)
        navigate(`/anuncio/${item.data.advertisement_id}`)
      }
      return
    }

    // anúncio da própria pessoa que ainda existe: leva para "Meus anúncios"
    if (item.data?.advertisement_id) {
      setIsOpen(false)
      navigate('/anuncios')
    }
  }

  async function readAll() {
    setItems((current) => current.map((entry) => ({ ...entry, read: true })))
    setUnread(0)
    markAllNotificationsRead(accessToken).catch(() => {})
  }

  const label = unread ? `Notificações, ${unread} não ${unread === 1 ? 'lida' : 'lidas'}` : 'Notificações'

  return (
    <div className={styles.wrapper} ref={containerRef}>
      <button
        ref={triggerRef}
        type="button"
        className={`${styles.trigger} ${isOpen ? styles.triggerOpen : ''}`}
        aria-label={label}
        aria-expanded={isOpen}
        aria-controls={panelId}
        onClick={toggle}
      >
        <BellIcon className={styles.icon} />
        {unread > 0 && <span className={styles.badge}>{unread > 9 ? '9+' : unread}</span>}
      </button>

      {isOpen && (
        <div id={panelId} className={styles.panel} role="dialog" aria-label="Notificações">
          <div className={styles.header}>
            <p className={styles.title}>Notificações</p>
            {unread > 0 && (
              <button type="button" className={styles.readAll} onClick={readAll}>
                Marcar todas como lidas
              </button>
            )}
          </div>

          {status === 'loading' && <p className={styles.state}>Carregando...</p>}
          {status === 'error' && items.length === 0 && (
            <p className={styles.state}>Não foi possível carregar as notificações.</p>
          )}
          {status !== 'loading' && status !== 'error' && items.length === 0 && (
            <p className={styles.state}>Nenhuma notificação por aqui.</p>
          )}

          {items.length > 0 && (
            <ul className={styles.list}>
              {items.map((item) => (
                <li key={item.id}>
                  <button
                    type="button"
                    className={`${styles.item} ${item.read ? '' : styles.itemUnread}`}
                    onClick={() => open(item)}
                  >
                    {!item.read && <span className={styles.dot} aria-label="Não lida" />}
                    <span className={styles.itemBody}>
                      <span className={styles.message}>{item.data?.message}</span>
                      {item.data?.reason && <span className={styles.reason}>Motivo: {item.data.reason}</span>}
                      <span className={styles.time}>{timeAgo(item.created_at)}</span>
                    </span>
                  </button>
                </li>
              ))}
            </ul>
          )}
        </div>
      )}
    </div>
  )
}
