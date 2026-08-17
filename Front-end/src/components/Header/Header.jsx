import { useState } from 'react'
import { Link, NavLink } from 'react-router-dom'
import { MapPinIcon, MenuIcon, CloseIcon } from '../icons/Icons'
import logoUrl from '../../assets/logo.png'
import { NAV_LINKS } from '../../data/mock'
import { useAuth } from '../../context/AuthContext'
import UserMenu from './UserMenu'
import styles from './Header.module.css'

function NavLinks({ className, onNavigate }) {
  return (
    <ul className={className}>
      {NAV_LINKS.map(({ label, to }) => (
        <li key={label}>
          {to ? (
            <NavLink
              to={to}
              className={({ isActive }) =>
                `${styles.navLink} ${isActive ? styles.navLinkActive : ''}`
              }
              onClick={onNavigate}
            >
              {label}
            </NavLink>
          ) : (
            <a className={styles.navLink} href="#">
              {label}
            </a>
          )}
        </li>
      ))}
      <li>
        <a className={styles.mapLink} href="#">
          <MapPinIcon className={styles.mapIcon} />
          Mapa Interativo
        </a>
      </li>
    </ul>
  )
}

function AuthActions({ className, onLoginClick, onRegisterClick, onAccountNavigate }) {
  const { isAuthenticated } = useAuth()

  // Autenticado, o par Entrar/Cadastre-se dá lugar ao menu da conta.
  if (isAuthenticated) {
    return (
      <div className={className}>
        <UserMenu onNavigate={onAccountNavigate} />
      </div>
    )
  }

  return (
    <div className={className}>
      <button type="button" className={styles.btnOutline} onClick={onLoginClick}>
        Entrar
      </button>
      <button type="button" className={styles.btnPrimary} onClick={onRegisterClick}>
        Cadastre-se
      </button>
    </div>
  )
}

export default function Header({ onLoginClick, onRegisterClick, onAccountNavigate }) {
  const [isMobileMenuOpen, setIsMobileMenuOpen] = useState(false)

  return (
    <header className={styles.header}>
      <div className={`container ${styles.inner}`}>
        {/* O alt nomeia o link para o leitor de tela: a marca é a única pista
            de que ele leva à página inicial. */}
        <Link className={styles.logo} to="/">
          <img className={styles.logoImage} src={logoUrl} alt="HomeLink — página inicial" />
        </Link>

        <NavLinks className={styles.nav} />

        <AuthActions
          className={styles.actions}
          onLoginClick={onLoginClick}
          onRegisterClick={onRegisterClick}
          onAccountNavigate={onAccountNavigate}
        />

        <button
          type="button"
          className={styles.menuToggle}
          aria-label={isMobileMenuOpen ? 'Fechar menu' : 'Abrir menu'}
          aria-expanded={isMobileMenuOpen}
          onClick={() => setIsMobileMenuOpen((open) => !open)}
        >
          {isMobileMenuOpen ? <CloseIcon /> : <MenuIcon />}
        </button>
      </div>

      {isMobileMenuOpen && (
        <div className={styles.mobilePanel}>
          <NavLinks
            className={styles.mobileNav}
            onNavigate={() => setIsMobileMenuOpen(false)}
          />
          <AuthActions
            className={styles.mobileActions}
            onLoginClick={onLoginClick}
            onRegisterClick={onRegisterClick}
            onAccountNavigate={(key) => {
              setIsMobileMenuOpen(false)
              onAccountNavigate?.(key)
            }}
          />
        </div>
      )}
    </header>
  )
}
