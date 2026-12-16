import { useEffect, useRef, useState } from 'react'
import { useQuery } from '@tanstack/react-query'
import { Link, useLocation } from 'react-router-dom'
import { api } from '../api/endpoints'
import { BRAND_NAME } from '../config'
import { useAuth } from '../state/auth'
import { useCart } from '../state/cart'
import { Icon, Logo } from './Icon'
import { CategoriesMenu } from './CategoriesMenu'
import { SearchBox } from './SearchBox'

export function Header() {
  const { user, logout } = useAuth()
  const { count } = useCart()
  const location = useLocation()
  const [menuOpen, setMenuOpen] = useState(false)
  const menuRef = useRef<HTMLDivElement>(null)
  const [categoriesOpen, setCategoriesOpen] = useState(false)
  const catnavRef = useRef<HTMLElement>(null)
  const categoriesButtonRef = useRef<HTMLButtonElement>(null)

  // Close the categories menu when the page changes (e.g. back button).
  // Updating state during render on a URL change is React's recommended way to react to it.
  const [lastLocation, setLastLocation] = useState(location.key)
  if (lastLocation !== location.key) {
    setLastLocation(location.key)
    setCategoriesOpen(false)
  }

  const { data: nav } = useQuery({ queryKey: ['navigation'], queryFn: api.navigation, staleTime: 5 * 60_000 })

  useEffect(() => {
    const close = (e: MouseEvent) => {
      if (menuRef.current && !menuRef.current.contains(e.target as Node)) setMenuOpen(false)
      if (catnavRef.current && !catnavRef.current.contains(e.target as Node)) setCategoriesOpen(false)
    }
    const onKey = (e: KeyboardEvent) => {
      if (e.key === 'Escape') {
        setMenuOpen(false)
        if (document.getElementById('categories-menu')) {
          setCategoriesOpen(false)
          categoriesButtonRef.current?.focus() // give focus back to the button that opened the menu
        }
      }
    }
    document.addEventListener('mousedown', close)
    document.addEventListener('keydown', onKey)
    return () => {
      document.removeEventListener('mousedown', close)
      document.removeEventListener('keydown', onKey)
    }
  }, [])

  const next = encodeURIComponent(location.pathname + location.search)

  return (
    <header className="header">
      <div className="container header__top">
        <Link to="/" className="brand" aria-label={`${BRAND_NAME} home`}>
          <Logo />
          <span className="brand__name">{BRAND_NAME}</span>
        </Link>

        <SearchBox />

        <div className="header__actions">
          <span className="header__locale" title="Language and currency">
            <Icon name="globe" size={18} /> English EU <span className="sep">|</span> EUR
          </span>
          <Link to="/cart" className="header__icon" aria-label={`Cart, ${count} items`}>
            <Icon name="cart" size={24} />
            {count > 0 && <span className="badge">{count}</span>}
          </Link>

          {user ? (
            <div className="account" ref={menuRef}>
              <button type="button" className="account__btn" onClick={() => setMenuOpen((o) => !o)} aria-expanded={menuOpen}>
                <Icon name="user" size={22} />
                <span className="account__name">{user.displayName}</span>
                <Icon name="chevronDown" size={16} />
              </button>
              {menuOpen && (
                <div className="account__menu">
                  <div className="account__email">{user.email}</div>
                  <Link to="/orders" onClick={() => setMenuOpen(false)}><Icon name="receipt" size={18} /> My orders &amp; keys</Link>
                  <Link to="/account" onClick={() => setMenuOpen(false)}><Icon name="user" size={18} /> My account</Link>
                  <Link to="/sell" onClick={() => setMenuOpen(false)}><Icon name="coins" size={18} /> {user.seller ? 'Seller dashboard' : 'Sell your keys'}</Link>
                  {user.isAdmin && <Link to="/admin" onClick={() => setMenuOpen(false)}><Icon name="shield" size={18} /> Admin panel</Link>}
                  <button type="button" onClick={() => { setMenuOpen(false); logout() }}><Icon name="logout" size={18} /> Log out</button>
                </div>
              )}
            </div>
          ) : (
            <div className="header__auth">
              <Icon name="user" size={22} />
              <Link to={`/login?next=${next}`}>Log in</Link>
              <span className="sep">|</span>
              <Link to={`/register?next=${next}`}>Register</Link>
            </div>
          )}
        </div>
      </div>

      <nav className="catnav" aria-label="Categories" ref={catnavRef}>
        <div className="container catnav__inner">
          <button
            ref={categoriesButtonRef}
            type="button"
            className={'catnav__all' + (categoriesOpen ? ' is-open' : '')}
            aria-expanded={categoriesOpen}
            aria-controls="categories-menu"
            onClick={() => setCategoriesOpen((open) => !open)}
          >
            <Icon name={categoriesOpen ? 'close' : 'menu'} size={22} /> Categories
            <Icon name="chevronDown" size={16} className={categoriesOpen ? 'rot-180' : ''} />
          </button>
          {nav?.links.map((link) => (
            <Link
              key={link.url}
              to={link.url}
              className={'catnav__link' + (location.pathname + location.search === link.url ? ' active' : '')}
            >
              {link.label}
            </Link>
          ))}
        </div>
        {categoriesOpen && <CategoriesMenu id="categories-menu" groups={nav?.categories} onNavigate={() => setCategoriesOpen(false)} />}
      </nav>
    </header>
  )
}
