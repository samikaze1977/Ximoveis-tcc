import { useEffect, useId, useRef, useState } from 'react'
import {
  BuildingIcon,
  ChevronDownIcon,
  HeartIcon,
  LogoutIcon,
  ShieldIcon,
  UserIcon,
} from '../icons/Icons'
import { useAuth } from '../../context/AuthContext'
import { initials } from '../../utils/userDisplay'
import styles from './UserMenu.module.css'

/**
 * `key` é o identificador estável entregue ao `onNavigate`; quem consome decide
 * para onde cada um leva (ACCOUNT_ROUTES, em App.jsx). Só entra aqui o que tem
 * tela: um item sem destino é um clique que não faz nada.
 */
const MENU_ITEMS = [
  { key: 'perfil', label: 'Perfil', Icon: UserIcon },
  { key: 'anuncios', label: 'Anúncios', Icon: BuildingIcon },
  { key: 'favoritos', label: 'Favoritos', Icon: HeartIcon },
]

/** Só para quem entrou como administrador; a API recusa os demais de qualquer forma. */
const ADMIN_ITEM = { key: 'admin', label: 'Administração', Icon: ShieldIcon }

function Avatar({ user }) {
  const letters = initials(user?.name)

  // A foto é escolhida na tela de perfil e chega em `avatar_url`; sem ela, o
  // avatar cai nas iniciais do nome.
  if (user?.avatar_url) {
    return <img className={styles.avatarImage} src={user.avatar_url} alt="" />
  }

  return (
    <span className={styles.avatarFallback} aria-hidden="true">
      {letters || <UserIcon className={styles.avatarIcon} />}
    </span>
  )
}

export default function UserMenu({ onNavigate }) {
  const { user, isAdmin, signOut } = useAuth()
  const menuItems = isAdmin ? [...MENU_ITEMS, ADMIN_ITEM] : MENU_ITEMS
  const [isOpen, setIsOpen] = useState(false)
  const containerRef = useRef(null)
  const triggerRef = useRef(null)
  const menuId = useId()

  useEffect(() => {
    if (!isOpen) return undefined

    function handlePointerDown(event) {
      if (!containerRef.current?.contains(event.target)) setIsOpen(false)
    }

    function handleKeyDown(event) {
      if (event.key !== 'Escape') return

      // Fechar pelo teclado devolve o foco ao botão: sem isso o foco volta para
      // o começo da página e a navegação por teclado se perde.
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

  function handleSelect(key) {
    setIsOpen(false)
    onNavigate?.(key)
  }

  return (
    <div className={styles.container} ref={containerRef}>
      <button
        type="button"
        ref={triggerRef}
        className={`${styles.trigger} ${isOpen ? styles.triggerOpen : ''}`}
        aria-haspopup="menu"
        aria-expanded={isOpen}
        aria-controls={isOpen ? menuId : undefined}
        aria-label={user?.name ? `Conta de ${user.name}` : 'Conta'}
        onClick={() => setIsOpen((open) => !open)}
      >
        <Avatar user={user} />
        <ChevronDownIcon className={`${styles.chevron} ${isOpen ? styles.chevronOpen : ''}`} />
      </button>

      {isOpen && (
        <div className={styles.dropdown} id={menuId} role="menu">
          <div className={styles.identity}>
            <p className={styles.name}>{user?.name || 'Minha conta'}</p>
            {user?.email && <p className={styles.email}>{user.email}</p>}
          </div>

          <ul className={styles.list}>
            {menuItems.map(({ key, label, Icon }) => (
              <li key={key}>
                <button
                  type="button"
                  role="menuitem"
                  className={styles.item}
                  onClick={() => handleSelect(key)}
                >
                  <Icon className={styles.itemIcon} />
                  {label}
                </button>
              </li>
            ))}

            <li>
              <button
                type="button"
                role="menuitem"
                className={`${styles.item} ${styles.itemDanger}`}
                onClick={() => {
                  setIsOpen(false)
                  // a sessão local já é encerrada pelo contexto mesmo se a rede falhar
                  signOut().catch(() => {})
                }}
              >
                <LogoutIcon className={styles.itemIcon} />
                Sair
              </button>
            </li>
          </ul>
        </div>
      )}
    </div>
  )
}
