import { useEffect } from 'react'
import { createPortal } from 'react-dom'
import { NavLink } from 'react-router-dom'
import {
  ArrowRightIcon,
  BuildingIcon,
  HeartIcon,
  HomeIcon,
  LogoutIcon,
  MapPinIcon,
  ShieldIcon,
  UserIcon,
  WrenchIcon,
} from '../icons/Icons'
import { useAuth } from '../../context/AuthContext'
import { initials } from '../../utils/userDisplay'
import NotificationBell from './NotificationBell'
import styles from './MobileMenu.module.css'

/** Navegação do site; "Anunciar" vira o botão de destaque no fim do menu. */
const LINKS = [
  { label: 'Comprar', to: '/comprar', Icon: HomeIcon },
  { label: 'Alugar', to: '/alugar', Icon: BuildingIcon },
  { label: 'Serviços', to: '/servicos', Icon: WrenchIcon },
  { label: 'Mapa', to: '/mapa', Icon: MapPinIcon },
]

/** Atalhos da conta: as mesmas chaves do menu do computador (ACCOUNT_ROUTES). */
const ACCOUNT_LINKS = [
  { key: 'perfil', label: 'Perfil', Icon: UserIcon },
  { key: 'anuncios', label: 'Meus anúncios', Icon: BuildingIcon },
  { key: 'favoritos', label: 'Favoritos', Icon: HeartIcon },
]

/**
 * Menu do celular. Ocupa a tela abaixo do cabeçalho, com rolagem própria, e
 * trava a página atrás enquanto está aberto. Logado: cartão da conta (nome,
 * e-mail e o sino), atalhos da conta, a navegação e "Anunciar" em destaque.
 * Sem login: a navegação e os botões de entrar e cadastrar.
 */
export default function MobileMenu({ onClose, onLoginClick, onRegisterClick, onAccountNavigate }) {
  const { isAuthenticated, isAdmin, user, signOut } = useAuth()
  const accountLinks = isAdmin
    ? [...ACCOUNT_LINKS, { key: 'admin', label: 'Administração', Icon: ShieldIcon }]
    : ACCOUNT_LINKS

  useEffect(() => {
    document.body.classList.add('no-scroll')

    function handleKeyDown(event) {
      if (event.key === 'Escape') onClose()
    }

    document.addEventListener('keydown', handleKeyDown)

    return () => {
      document.body.classList.remove('no-scroll')
      document.removeEventListener('keydown', handleKeyDown)
    }
  }, [onClose])

  function goToAccount(key) {
    onClose()
    onAccountNavigate?.(key)
  }

  // Vai direto no <body> (portal): o cabeçalho tem backdrop-filter, que vira a
  // referência do position: fixed dos filhos, e o painel ficava espremido
  // dentro dos 76 px do cabeçalho em vez de ocupar a tela.
  return createPortal(
    <div className={styles.panel} id="menu-celular">
      {isAuthenticated && (
        <section className={styles.account} aria-label="Sua conta">
          <div className={styles.identity}>
            {user?.avatar_url ? (
              <img className={styles.avatar} src={user.avatar_url} alt="" />
            ) : (
              <span className={`${styles.avatar} ${styles.avatarInitials}`} aria-hidden="true">
                {initials(user?.name) || <UserIcon className={styles.avatarIcon} />}
              </span>
            )}
            <div className={styles.identityText}>
              <p className={styles.name}>{user?.name || 'Minha conta'}</p>
              {user?.email && <p className={styles.email}>{user.email}</p>}
            </div>
            <NotificationBell />
          </div>

          <ul className={styles.shortcuts}>
            {accountLinks.map(({ key, label, Icon }) => (
              <li key={key}>
                <button type="button" className={styles.shortcut} onClick={() => goToAccount(key)}>
                  <Icon className={styles.shortcutIcon} />
                  {label}
                </button>
              </li>
            ))}
          </ul>
        </section>
      )}

      <nav aria-label="Navegação principal">
        <p className={styles.sectionLabel}>Explorar</p>
        <ul className={styles.links}>
          {LINKS.map(({ label, to, Icon }) => (
            <li key={to}>
              <NavLink
                to={to}
                onClick={onClose}
                className={({ isActive }) => `${styles.link} ${isActive ? styles.linkActive : ''}`}
              >
                <span className={styles.linkIconWrap}>
                  <Icon className={styles.linkIcon} />
                </span>
                {label}
                <ArrowRightIcon className={styles.linkArrow} />
              </NavLink>
            </li>
          ))}
        </ul>
      </nav>

      <NavLink to="/anunciar" onClick={onClose} className={styles.cta}>
        Anunciar imóvel ou serviço
      </NavLink>

      {isAuthenticated ? (
        <button
          type="button"
          className={styles.logout}
          onClick={() => {
            onClose()
            // a sessão local já é encerrada pelo contexto mesmo se a rede falhar
            signOut().catch(() => {})
          }}
        >
          <LogoutIcon className={styles.logoutIcon} />
          Sair da conta
        </button>
      ) : (
        <div className={styles.authButtons}>
          <button
            type="button"
            className={styles.secondary}
            onClick={() => {
              onClose()
              onLoginClick?.()
            }}
          >
            Entrar
          </button>
          <button
            type="button"
            className={styles.primary}
            onClick={() => {
              onClose()
              onRegisterClick?.()
            }}
          >
            Cadastre-se
          </button>
        </div>
      )}
    </div>,
    document.body,
  )
}
