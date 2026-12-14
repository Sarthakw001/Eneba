import { useRef } from 'react'
import { Link } from 'react-router-dom'
import type { ProductCard as Card } from '../api/types'
import { Icon } from './Icon'
import { ProductCard, ProductCardSkeleton } from './ProductCard'

interface Props {
  title?: string | null
  products?: Card[]
  loading?: boolean
  viewAllUrl?: string | null
}

/** A horizontal row of product cards with scroll arrows. */
export function ProductRail({ title, products, loading, viewAllUrl }: Props) {
  const scroller = useRef<HTMLDivElement>(null)
  const scroll = (dir: 1 | -1) => scroller.current?.scrollBy({ left: dir * scroller.current.clientWidth * 0.8, behavior: 'smooth' })

  if (!loading && (!products || products.length === 0)) return null

  return (
    <section className="rail">
      {(title || viewAllUrl) && (
        <div className="rail__head">
          {title && <h2 className="section-title">{title}</h2>}
          <div className="rail__controls">
            <button type="button" className="icon-btn" onClick={() => scroll(-1)} aria-label="Scroll left"><Icon name="chevronLeft" /></button>
            <button type="button" className="icon-btn" onClick={() => scroll(1)} aria-label="Scroll right"><Icon name="chevronRight" /></button>
          </div>
        </div>
      )}
      <div className="rail__track" ref={scroller}>
        {loading
          ? Array.from({ length: 5 }, (_, i) => <ProductCardSkeleton key={i} />)
          : products!.map((p) => <ProductCard key={p.id} product={p} />)}
      </div>
      {viewAllUrl && (
        <div className="rail__more">
          <Link to={viewAllUrl} className="btn btn--outline">View all</Link>
        </div>
      )}
    </section>
  )
}
