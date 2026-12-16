import { useEffect, useState } from 'react'
import { keepPreviousData, useQuery } from '@tanstack/react-query'
import { Link, useNavigate } from 'react-router-dom'
import { assetUrl } from '../api/client'
import { api } from '../api/endpoints'
import type { CartQuote, QuoteItem } from '../api/types'
import { Breadcrumbs, EmptyState, ErrorState, Spinner } from '../components/Feedback'
import { Icon } from '../components/Icon'
import { formatPrice, ratingText } from '../lib/format'
import { useAuth } from '../state/auth'
import { useCart } from '../state/cart'

export function CartPage() {
  const cart = useCart()
  const { user } = useAuth()
  const navigate = useNavigate()

  // Prices and stock always come from the server.
  const { data: quote, error, isLoading, refetch } = useQuery({
    queryKey: ['quote', cart.lines],
    queryFn: () => api.quote(cart.lines),
    enabled: cart.lines.length > 0,
    placeholderData: keepPreviousData,
    // Sellers can change prices and other buyers take keys, so check again every 15 seconds.
    refetchInterval: 15_000,
    refetchOnWindowFocus: true,
  })

  // Remember the price each line had before, to tell the buyer when a seller changed it.
  // (Updated while rendering when a new quote arrives, which is React's way to follow changing data.)
  const [prices, setPrices] = useState({ quote: undefined as CartQuote | undefined, last: new Map<number, number>(), old: new Map<number, number>() })
  if (quote && quote !== prices.quote) {
    const last = new Map(prices.last)
    const old = new Map(prices.old)
    for (const item of quote.items) {
      if (item.unitPriceCents === undefined) continue
      const before = last.get(item.offerId)
      if (before !== undefined && before !== item.unitPriceCents) old.set(item.offerId, before)
      last.set(item.offerId, item.unitPriceCents)
    }
    setPrices({ quote, last, old })
  }
  const oldPrices = prices.old

  // If a seller has fewer keys now, lower the quantity in the cart to match.
  useEffect(() => {
    quote?.items.forEach((item) => {
      if (item.problem === 'quantity_reduced' && item.quantity > 0) cart.setQuantity(item.offerId, item.quantity)
    })
  }, [quote]) // eslint-disable-line react-hooks/exhaustive-deps

  if (cart.lines.length === 0) {
    return (
      <div className="container page">
        <EmptyState icon="cart" title="Your cart is empty" action={{ to: '/store', label: 'Find something to play' }}>
          Add games, gift cards or subscriptions and they will show up here.
        </EmptyState>
      </div>
    )
  }

  const blocked = quote?.items.some((i) => !i.available) ?? true

  return (
    <div className="container page">
      <Breadcrumbs items={[{ label: 'Cart' }]} />
      <h1 className="page-title">Your cart</h1>

      {error && !quote ? <ErrorState error={error} onRetry={() => refetch()} /> : isLoading || !quote ? <Spinner /> : (
        <div className="cart">
          <div className="cart__items">
            {quote.items.map((item) => (
              <CartRow key={item.offerId} item={item} oldPriceCents={oldPrices.get(item.offerId)} onQuantity={(q) => cart.setQuantity(item.offerId, q)} onRemove={() => cart.remove(item.offerId)} />
            ))}
          </div>

          <aside className="summary">
            <h2>Order summary</h2>
            <div className="summary__row"><span>Items</span><span>{quote.items.reduce((s, i) => s + i.quantity, 0)}</span></div>
            <div className="summary__row summary__total"><span>Total</span><span>{formatPrice(quote.totalCents)}</span></div>
            {blocked && <p className="summary__warn">Remove unavailable items to continue.</p>}
            <button type="button" className="btn btn--primary btn--block" disabled={blocked} onClick={() => navigate('/checkout')}>
              Continue to checkout
            </button>
            {!user && <p className="summary__note"><Icon name="lock" size={16} /> You will sign in or create an account at checkout.</p>}
            <Link to="/store" className="summary__back">Continue shopping</Link>
          </aside>
        </div>
      )}
    </div>
  )
}

function CartRow({ item, oldPriceCents, onQuantity, onRemove }: { item: QuoteItem; oldPriceCents?: number; onQuantity: (q: number) => void; onRemove: () => void }) {
  if (!item.product) {
    return (
      <div className="cart-row is-unavailable">
        <div className="cart-row__info"><strong>This offer no longer exists.</strong></div>
        <button type="button" className="icon-btn" onClick={onRemove} aria-label="Remove"><Icon name="trash" /></button>
      </div>
    )
  }

  const max = item.maxQuantity ?? 0
  return (
    <div className={'cart-row' + (item.available ? '' : ' is-unavailable')}>
      <Link to={`/product/${item.product.slug}`} className="cart-row__cover">
        <img src={assetUrl(item.product.coverUrl)} alt="" width={72} height={96} />
      </Link>
      <div className="cart-row__info">
        <Link to={`/product/${item.product.slug}`} className="cart-row__title">{item.product.title}</Link>
        <div className="cart-row__meta">{item.product.platform} · <span className="text-teal">{item.product.region}</span></div>
        <div className="cart-row__meta">Seller: {item.seller?.name} <Icon name="star" size={12} className="text-yellow" /> {ratingText(item.seller?.rating ?? 0)}</div>
        {item.problem === 'out_of_stock' && <div className="cart-row__problem">Sold out. Please remove it or pick another seller.</div>}
        {item.problem === 'quantity_reduced' && <div className="cart-row__problem">Only {item.maxQuantity} left. We changed the quantity.</div>}
        {oldPriceCents !== undefined && oldPriceCents !== item.unitPriceCents && (
          <div className="cart-row__notice">The seller changed the price: was {formatPrice(oldPriceCents)}, now {formatPrice(item.unitPriceCents)}.</div>
        )}
      </div>
      <div className="stepper" aria-label="Quantity">
        <button type="button" onClick={() => onQuantity(item.quantity - 1)} disabled={item.quantity <= 1} aria-label="Less"><Icon name="minus" size={16} /></button>
        <span>{item.quantity}</span>
        <button type="button" onClick={() => onQuantity(item.quantity + 1)} disabled={item.quantity >= max} aria-label="More"><Icon name="plus" size={16} /></button>
      </div>
      <div className="cart-row__price">
        <strong>{formatPrice(item.lineTotalCents)}</strong>
        {item.quantity > 1 && <span className="muted">{formatPrice(item.unitPriceCents)} each</span>}
      </div>
      <button type="button" className="icon-btn" onClick={onRemove} aria-label="Remove"><Icon name="trash" /></button>
    </div>
  )
}
