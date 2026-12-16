import { useEffect, useRef, useState, type ReactNode } from 'react'
import { useQuery } from '@tanstack/react-query'
import { Link, useNavigate, useParams } from 'react-router-dom'
import { ApiError, assetUrl } from '../api/client'
import { api } from '../api/endpoints'
import type { Offer, ProductDetails } from '../api/types'
import { Breadcrumbs, EmptyState, ErrorState, Spinner } from '../components/Feedback'
import { Icon } from '../components/Icon'
import { ProductRail } from '../components/ProductRail'
import { formatDate, formatPrice, initials, ratingLabel, ratingText } from '../lib/format'
import { useCart } from '../state/cart'
import { useToast } from '../state/toast'

/** One product with all seller offers, so the buyer can compare price and seller rating. */
export function ProductPage() {
  const { slug = '' } = useParams()
  const navigate = useNavigate()
  const cart = useCart()
  const toast = useToast()
  const [showGuide, setShowGuide] = useState(false)

  // Stock and prices change when people buy or sellers upload keys, so ask again every 10 seconds
  // (only while the tab is visible). The API answers "304 Not Modified" when nothing changed.
  const { data, error, isLoading, refetch } = useQuery({
    queryKey: ['product', slug],
    queryFn: () => api.product(slug),
    refetchInterval: 10_000,
    refetchOnWindowFocus: true,
    staleTime: 5_000,
  })
  const changed = useChangedOffers(data?.offers)

  if (isLoading) return <div className="container page"><Spinner /></div>
  if (error instanceof ApiError && error.status === 404) {
    return <div className="container page"><EmptyState title="Product not found" action={{ to: '/store', label: 'Back to the store' }}>It may have been removed.</EmptyState></div>
  }
  if (error || !data) return <div className="container page"><ErrorState error={error} onRetry={() => refetch()} /></div>

  const { product, offers, bestOfferId, editions, similar } = data
  const best = offers.find((o) => o.id === bestOfferId) ?? null
  const otherOffers = offers.filter((o) => o.inStock && o.id !== bestOfferId)
  const cheapestOther = otherOffers.length ? Math.min(...otherOffers.map((o) => o.priceCents)) : null

  const addToCart = (offer: Offer) => {
    cart.add(offer.id)
    toast(`Added to cart: ${product.title}`, { to: '/cart', label: 'View cart' })
  }
  const buyNow = (offer: Offer) => {
    cart.add(offer.id)
    navigate('/cart')
  }

  return (
    <div className="container page product">
      <Breadcrumbs items={[
        { label: 'Store', to: '/store' },
        { label: product.typeLabel, to: `/store?type=${product.type}` },
        { label: product.platform.name, to: `/store?platform=${product.platform.slug}` },
        { label: product.title },
      ]} />

      <div className="product__top">
        <div className="product__cover">
          <img src={assetUrl(product.coverUrl)} alt={product.title} width={300} height={400} />
        </div>

        <div className="product__info">
          {product.genres.length > 0 && (
            <div className="product__genres">
              {product.genres.map((g) => <Link key={g.slug} to={`/store?genre=${g.slug}`} className="pill">{g.name}</Link>)}
            </div>
          )}
          <h1 className="product__title">{product.title}</h1>

          <div className="features">
            <Feature icon="checkCircle" title={product.region.name} accent="teal">
              {product.region.description}
            </Feature>
            <Feature icon={product.platform.slug} title={product.platform.name} accent="yellow">
              Activate / redeem on {product.platform.name}.{' '}
              <button type="button" className="link-yellow" onClick={() => setShowGuide((s) => !s)}>Activation guide</button>
              {showGuide && <span className="features__guide">{product.platform.activationHint}</span>}
            </Feature>
            <Feature icon="key" title="Digital key">
              This is a digital product (CD-KEY). <span className="text-teal">Instant delivery</span> after payment.
            </Feature>
            <Feature icon="refund" title="Instant refunds">
              Changed your mind? Keys you have not revealed can be refunded.
            </Feature>
          </div>

          <dl className="product__facts">
            {product.developer && <><dt>Developer</dt><dd>{product.developer}</dd></>}
            {product.publisher && <><dt>Publisher</dt><dd>{product.publisher}</dd></>}
            {product.releaseDate && <><dt>Release date</dt><dd>{formatDate(product.releaseDate)}</dd></>}
            <dt>Type</dt><dd>{product.typeLabel}</dd>
          </dl>
        </div>

        <aside className="buybox">
          {best ? (
            <>
              <div className="buybox__label">Featured offer</div>
              {best.discountPercent > 0 && (
                <div className="buybox__was">
                  <s>{formatPrice(product.msrpCents)}</s> <span className="discount">-{best.discountPercent}%</span>
                </div>
              )}
              <div className={'buybox__price' + (changed.has(best.id) ? ' is-changed' : '')}>{formatPrice(best.priceCents)}</div>
              <div className="buybox__seller">
                Sold by <strong>{best.seller.name}</strong>
                {best.seller.verified && <Icon name="checkCircle" size={16} className="text-teal" />}
                <span className="rating"><Icon name="star" size={14} /> {ratingText(best.seller.rating)}</span>
              </div>
              <div className="buybox__actions">
                <button type="button" className="btn btn--primary btn--block" onClick={() => buyNow(best)}>Buy now</button>
                <button type="button" className="btn btn--outline btn--square" onClick={() => addToCart(best)} aria-label="Add to cart">
                  <Icon name="plus" size={16} /><Icon name="cart" size={20} />
                </button>
              </div>
              {best.stock <= 5 && <div className="buybox__stock">Only {best.stock} left at this price</div>}
              {otherOffers.length > 0 && (
                <a href="#offers" className="buybox__more">+{otherOffers.length} offers from {formatPrice(cheapestOther)}</a>
              )}
            </>
          ) : (
            <>
              <div className="buybox__label">Out of stock</div>
              <p className="muted">No seller has keys for this product right now. Check other editions below.</p>
            </>
          )}
          <div className="buybox__safe">
            <Icon name="shield" size={20} />
            <span><strong>Safe checkout</strong> Test-mode payment, keys delivered instantly.</span>
          </div>
        </aside>
      </div>

      <section className="product__section">
        <h2 className="section-title section-title--sm">About this product</h2>
        <p className="product__description">{product.description}</p>
      </section>

      <section className="product__section" id="offers">
        <h2 className="section-title section-title--sm offers__title">
          <span><span className="text-teal">{offers.length}</span> offers</span>
          <span className="live" title="Prices and stock update by themselves"><span className="live__dot" /> Live stock</span>
        </h2>
        <div className="offers">
          {offers.map((offer) => (
            <OfferRow key={offer.id} offer={offer} product={product} featured={offer.id === bestOfferId} changed={changed.has(offer.id)} onBuy={() => buyNow(offer)} onAdd={() => addToCart(offer)} />
          ))}
        </div>
      </section>

      {editions.length > 0 && <ProductRail title="Other editions" products={editions} />}
      {similar.length > 0 && <ProductRail title="You may also like" products={similar} />}
    </div>
  )
}

function Feature({ icon, title, accent, children }: { icon: string; title: string; accent?: 'teal' | 'yellow'; children: ReactNode }) {
  return (
    <div className="feature">
      <span className={'feature__icon' + (accent ? ` is-${accent}` : '')}><Icon name={icon} size={30} /></span>
      <div>
        <div className="feature__title">{title}</div>
        <div className="feature__text">{children}</div>
      </div>
    </div>
  )
}

/**
 * Offer ids whose price or stock just changed after a refresh, so the page can flash them.
 * The set empties itself after 3 seconds.
 */
function useChangedOffers(offers: Offer[] | undefined): Set<number> {
  const previous = useRef<Map<number, string> | null>(null)
  const [changed, setChanged] = useState<Set<number>>(() => new Set())

  useEffect(() => {
    if (!offers) return
    const now = new Map(offers.map((o) => [o.id, `${o.priceCents}:${o.stock}`]))
    const before = previous.current
    previous.current = now
    if (!before) return
    const ids = new Set([...now].filter(([id, value]) => before.get(id) !== value).map(([id]) => id))
    if (ids.size === 0) return
    setChanged(ids)
    const timer = window.setTimeout(() => setChanged(new Set()), 3000)
    return () => window.clearTimeout(timer)
  }, [offers])

  return changed
}

function OfferRow({ offer, product, featured, changed, onBuy, onAdd }: { offer: Offer; product: ProductDetails; featured: boolean; changed: boolean; onBuy: () => void; onAdd: () => void }) {
  return (
    <div className={'offer' + (featured ? ' is-featured' : '') + (offer.inStock ? '' : ' is-soldout') + (changed ? ' is-changed' : '')}>
      <span className="offer__avatar" style={{ background: offer.seller.avatarColor }}>{initials(offer.seller.name)}</span>
      <div className="offer__seller">
        <div className="offer__name">
          {offer.seller.name}
          {offer.seller.verified && <Icon name="checkCircle" size={16} className="text-teal" aria-label="Verified seller" />}
          {featured && <span className="tag">Best price</span>}
        </div>
        <div className="offer__rating">
          <Icon name="star" size={14} className="text-yellow" /> <strong>{ratingText(offer.seller.rating)}</strong> {offer.seller.rating > 0 && <>{ratingLabel(offer.seller.rating)} rating</>}
          {offer.seller.reviewsCount > 0 && <span className="muted"> · {offer.seller.reviewsCount.toLocaleString('en')} reviews</span>}
        </div>
      </div>
      <div className="offer__price">
        {offer.discountPercent > 0 && <div className="offer__was"><s>{formatPrice(product.msrpCents)}</s> <span className="discount">-{offer.discountPercent}%</span></div>}
        <div className="offer__amount">{formatPrice(offer.priceCents)}</div>
        <div className="offer__stock">{offer.inStock ? `${offer.stock} in stock` : 'Sold out'}</div>
      </div>
      <div className="offer__actions">
        <button type="button" className="btn btn--outline" onClick={onBuy} disabled={!offer.inStock}>Buy now</button>
        <button type="button" className="icon-btn" onClick={onAdd} disabled={!offer.inStock} aria-label={`Add ${offer.seller.name} offer to cart`}><Icon name="cart" /></button>
      </div>
    </div>
  )
}
