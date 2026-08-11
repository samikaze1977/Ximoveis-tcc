import { useState } from 'react'
import { HomeIcon, MapPinIcon, MenuIcon, CloseIcon } from '../icons/Icons'
import { NAV_LINKS } from '../../data/mock'
import { useAuth } from '../../context/AuthContext'
import styles from './Header.module.css'

function NavLinks({ className }) {
  return (
    <ul className={className}>
      {NAV_LINKS.map((label) => (
        <li key={label}>
          <a className={styles.navLink} href="#">
            {label}
          </a>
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

function firstName(fullName) {
  return typeof fullName === 'string' ? fullName.trim().split(' ')[0] : ''
}

function AuthActions({ className, onLoginClick, onRegisterClick }) {
  const { user, isAuthenticated, signOut } = useAuth()

  if (isAuthenticated) {
    // Saudar sem nome é melhor do que derrubar o cabeçalho por causa dele.
    const name = firstName(user?.name)

    return (
      <div className={className}>
        <span className={styles.greeting}>{name ? `Olá, ${name}` : 'Olá'}</span>
        <button type="button" className={styles.btnOutline} onClick={signOut}>
          Sair
        </button>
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

export default function Header({ onLoginClick, onRegisterClick, onLogoClick }) {
  const [isMobileMenuOpen, setIsMobileMenuOpen] = useState(false)

  function handleLogoClick(event) {
    event.preventDefault()
    onLogoClick?.()
  }

  return (
    <header className={styles.header}>
      <div className={`container ${styles.inner}`}>
        <a className={styles.logo} href="#" onClick={handleLogoClick}>
          <HomeIcon className={styles.logoIcon} />
          Imóvel<span className={styles.logoHub}>Hub</span>
        </a>

        <NavLinks className={styles.nav} />

        <AuthActions
          className={styles.actions}
          onLoginClick={onLoginClick}
          onRegisterClick={onRegisterClick}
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
          <NavLinks className={styles.mobileNav} />
          <AuthActions
            className={styles.mobileActions}
            onLoginClick={onLoginClick}
            onRegisterClick={onRegisterClick}
          />
        </div>
      )}
    </header>
  )
}
