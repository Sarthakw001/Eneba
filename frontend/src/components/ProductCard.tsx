import { Link } from 'react-router-dom'
import { assetUrl } from '../api/client'
import type { ProductCard as Card } from '../api/types'
import { formatPrice } from '../lib/format'
import { Icon } from './Icon'

/** The product tile used in the store grid and in homepage rails. Same layout as Eneba's cards. */
export function ProductCard({ product }: { product: Card }) {
  const soldOut = product.priceCents === null

  return (
    <Link to={`/product/${product.slug}`} className={'pcard' + (soldOut ? ' is-soldout' : '')}>
      <div className="pcard__media">
        <img src={assetUrl(product.coverUrl)} alt="" loading="lazy" width={300} height={400} />
        {product.discountPercent >= 10 && <span className="pcard__badge">-{product.discountPercent}%</span>}
        <span className="pcard__platform">
          <Icon name={product.platform.slug} size={14} /> {product.platform.name}
        </span>
      </div>
      <div className="pcard__body">
        <h3 className="pcard__title">{product.title}</h3>
        <div className="pcard__region">{product.region.name}</div>
        {soldOut ? (
          <div className="pcard__soldout">Out of stock</div>
        ) : (
          <>
            {product.discountPercent > 0 && (
              <div className="pcard__was">
                <s>{formatPrice(product.msrpCents)}</s> <span className="discount">-{product.discountPercent}%</span>
              </div>
            )}
            <div className="pcard__from">From</div>
            <div className="pcard__price">{formatPrice(product.priceCents)}</div>
          </>
        )}
      </div>
    </Link>
  )
}

export function ProductCardSkeleton() {
  return (
    <div className="pcard is-skeleton" aria-hidden="true">
      <div className="pcard__media skeleton" />
      <div className="pcard__body">
        <div className="skeleton skeleton--line" />
        <div className="skeleton skeleton--line short" />
        <div className="skeleton skeleton--price" />
      </div>
    </div>
  )
}
