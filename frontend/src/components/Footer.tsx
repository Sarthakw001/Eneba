import { Link } from 'react-router-dom'
import { BRAND_NAME } from '../config'
import { Icon, Logo } from './Icon'

const YEAR = new Date().getFullYear()

export function Footer() {
  return (
    <footer className="footer">
      <div className="container footer__trust">
        <div><Icon name="bolt" size={26} /><span><strong>Instant delivery</strong>Keys appear right after payment</span></div>
        <div><Icon name="shield" size={26} /><span><strong>Safe checkout</strong>Test-mode payments, no real money</span></div>
        <div><Icon name="refund" size={26} /><span><strong>Refunds</strong>For keys you have not revealed</span></div>
        <div><Icon name="star" size={26} /><span><strong>Rated sellers</strong>Compare offers from many shops</span></div>
      </div>
      <div className="container footer__main">
        <div className="footer__brand">
          <Link to="/" className="brand"><Logo /><span className="brand__name">{BRAND_NAME}</span></Link>
          <p>A demo marketplace for digital games, gift cards and subscriptions, made in Eneba's style for the Eneba Intern Assignment 2027.</p>
        </div>
        <div>
          <h4>Shop</h4>
          <Link to="/store">All products</Link>
          <Link to="/store?type=game&sort=discount">Cheap games</Link>
          <Link to="/store?type=gift_card,game_points">Gift cards &amp; top-ups</Link>
          <Link to="/store?type=subscription">Subscriptions</Link>
        </div>
        <div>
          <h4>Account</h4>
          <Link to="/orders">My orders</Link>
          <Link to="/cart">Cart</Link>
          <Link to="/login">Log in</Link>
          <Link to="/register">Register</Link>
        </div>
        <div>
          <h4>Good to know</h4>
          <p className="footer__note">Product names belong to their owners. Covers are generated pictures, not official art. Payments are simulated.</p>
        </div>
      </div>
      <div className="footer__bottom">© {YEAR} {BRAND_NAME} · Demo project</div>
    </footer>
  )
}
