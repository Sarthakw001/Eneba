import { useEffect, useState, type FormEvent } from 'react'
import { keepPreviousData, useQuery } from '@tanstack/react-query'
import { Link, useSearchParams } from 'react-router-dom'
import { api } from '../api/endpoints'
import type { CatalogResponse, FacetOption } from '../api/types'
import { Breadcrumbs, EmptyState, ErrorState } from '../components/Feedback'
import { Icon } from '../components/Icon'
import { ProductCard, ProductCardSkeleton } from '../components/ProductCard'
import { formatPrice } from '../lib/format'

const SORT_OPTIONS: { value: string; label: string; needsQuery?: boolean }[] = [
  { value: 'relevance', label: 'Best match', needsQuery: true },
  { value: 'popular', label: 'Popularity: Most popular' },
  { value: 'price_asc', label: 'Price: Low to high' },
  { value: 'price_desc', label: 'Price: High to low' },
  { value: 'discount', label: 'Biggest discount' },
  { value: 'newest', label: 'Release date: Newest' },
  { value: 'name', label: 'Name: A–Z' },
]

/** Filter groups in the sidebar. `param` is the URL query parameter. */
const GROUPS: { param: string; facet: keyof Omit<CatalogResponse['facets'], 'price'>; title: string }[] = [
  { param: 'type', facet: 'types', title: 'Type' },
  { param: 'platform', facet: 'platforms', title: 'Platform' },
  { param: 'region', facet: 'regions', title: 'Region' },
  { param: 'genre', facet: 'genres', title: 'Genre' },
]

/**
 * The store. All filter state lives in the URL (?platform=steam&sort=price_asc...),
 * so results can be shared and the back button works.
 */
export function StorePage() {
  const [params, setParams] = useSearchParams()
  const [filtersOpen, setFiltersOpen] = useState(false)
  const query = params.get('q') ?? ''

  const apiParams = new URLSearchParams(params)
  apiParams.set('perPage', '24')

  const { data, error, isLoading, isFetching, refetch } = useQuery({
    queryKey: ['products', apiParams.toString()],
    queryFn: ({ signal }) => api.products(apiParams, signal),
    placeholderData: keepPreviousData,
  })

  const page = params.get('page')
  useEffect(() => {
    window.scrollTo({ top: 0 })
  }, [page])

  const update = (changes: Record<string, string | null>) => {
    const next = new URLSearchParams(params)
    for (const [key, value] of Object.entries(changes)) {
      if (value === null || value === '') next.delete(key)
      else next.set(key, value)
    }
    if (!('page' in changes)) next.delete('page') // new filters start at page 1
    setParams(next)
  }

  const toggle = (param: string, slug: string) => {
    const current = (params.get(param) ?? '').split(',').filter(Boolean)
    const next = current.includes(slug) ? current.filter((s) => s !== slug) : [...current, slug]
    update({ [param]: next.join(',') || null })
  }

  const activeChips: { label: string; remove: () => void }[] = []
  if (data) {
    for (const group of GROUPS) {
      for (const option of data.facets[group.facet].filter((o) => o.selected)) {
        activeChips.push({ label: option.name, remove: () => toggle(group.param, option.slug) })
      }
    }
  }
  if (params.get('priceMin') || params.get('priceMax')) {
    activeChips.push({
      label: `€${params.get('priceMin') || '0'} – €${params.get('priceMax') || '∞'}`,
      remove: () => update({ priceMin: null, priceMax: null }),
    })
  }
  if (params.get('inStock')) activeChips.push({ label: 'In stock', remove: () => update({ inStock: null }) })

  const clearAll = () => setParams(query ? new URLSearchParams({ q: query }) : new URLSearchParams())

  return (
    <div className="container page store">
      <Breadcrumbs items={query ? [{ label: 'Store', to: '/store' }, { label: 'Search' }] : [{ label: 'Store' }]} />
      <h1 className="page-title">{query ? <>Results for “{query}”</> : pageTitle(params)}</h1>

      {data?.didYouMean && query && (
        <p className="did-you-mean">
          Did you mean <Link to={`/store?q=${encodeURIComponent(data.didYouMean)}`}>{data.didYouMean}</Link>?
          {data.total > 0 && <span> Showing results for “{data.didYouMean}” too.</span>}
        </p>
      )}

      <div className="store__layout">
        <aside className={'filters' + (filtersOpen ? ' is-open' : '')} aria-label="Filters">
          <div className="filters__mobile-head">
            <strong>Filters</strong>
            <button type="button" className="icon-btn" onClick={() => setFiltersOpen(false)} aria-label="Close filters"><Icon name="close" /></button>
          </div>

          <PriceFilter
            key={`${params.get('priceMin')}-${params.get('priceMax')}`}
            min={params.get('priceMin') ?? ''}
            max={params.get('priceMax') ?? ''}
            range={data?.facets.price}
            onApply={(min, max) => update({ priceMin: min, priceMax: max })}
          />

          {GROUPS.map((group) => (
            <FilterGroup
              key={group.param}
              title={group.title}
              options={data?.facets[group.facet] ?? []}
              onToggle={(slug) => toggle(group.param, slug)}
            />
          ))}

          <div className="filter">
            <label className="check">
              <input type="checkbox" checked={!!params.get('inStock')} onChange={(e) => update({ inStock: e.target.checked ? '1' : null })} />
              <span className="check__box"><Icon name="check" size={14} /></span>
              <span className="check__label">In stock only</span>
            </label>
          </div>
        </aside>

        <section className="store__results">
          <div className="store__bar">
            <button type="button" className="btn btn--outline store__filters-btn" onClick={() => setFiltersOpen(true)}>
              <Icon name="filter" size={18} /> Filters {activeChips.length > 0 && `(${activeChips.length})`}
            </button>
            {activeChips.map((chip) => (
              <button key={chip.label} type="button" className="filter-chip" onClick={chip.remove}>
                {chip.label} <Icon name="close" size={14} />
              </button>
            ))}
            {activeChips.length > 0 && <button type="button" className="link-yellow" onClick={clearAll}>Clear all</button>}
          </div>

          <div className="store__meta">
            <span>Results found: <strong>{data ? data.total : '…'}</strong></span>
            <label className="sort">
              <Icon name="filter" size={18} />
              <span className="visually-hidden">Sort by</span>
              <select value={data?.sort ?? params.get('sort') ?? 'popular'} onChange={(e) => update({ sort: e.target.value })}>
                {SORT_OPTIONS.filter((o) => !o.needsQuery || query).map((o) => <option key={o.value} value={o.value}>{o.label}</option>)}
              </select>
            </label>
          </div>

          {error ? (
            <ErrorState error={error} onRetry={() => refetch()} />
          ) : isLoading ? (
            <div className="grid">{Array.from({ length: 8 }, (_, i) => <ProductCardSkeleton key={i} />)}</div>
          ) : data!.items.length === 0 ? (
            <EmptyState title="No products found" action={{ to: '/store', label: 'Browse all products' }}>
              {query ? 'Try a different spelling or fewer words.' : 'Try removing some filters.'}
            </EmptyState>
          ) : (
            <>
              <div className={'grid' + (isFetching ? ' is-updating' : '')}>
                {data!.items.map((p) => <ProductCard key={p.id} product={p} />)}
              </div>
              <Pagination page={data!.page} pages={data!.pages} onChange={(page) => update({ page: String(page) })} />
            </>
          )}
        </section>
      </div>
    </div>
  )
}

function pageTitle(params: URLSearchParams): string {
  const type = params.get('type')
  if (type === 'gift_card,game_points' || type === 'gift_card') return 'Gift cards and top-ups'
  if (type === 'subscription') return 'Subscriptions'
  if (type === 'software') return 'Software keys'
  if (type === 'dlc') return 'DLC and expansions'
  if (params.get('sort') === 'discount') return 'Cheap games and best deals'
  return 'Buy the best video game keys at the best price!'
}

function FilterGroup({ title, options, onToggle }: { title: string; options: FacetOption[]; onToggle: (slug: string) => void }) {
  const [open, setOpen] = useState(true)
  const [showAll, setShowAll] = useState(false)
  if (options.length === 0) return null
  const selectedCount = options.filter((o) => o.selected).length
  const visible = showAll ? options : options.slice(0, 6)

  return (
    <div className="filter">
      <button type="button" className="filter__head" onClick={() => setOpen((o) => !o)} aria-expanded={open}>
        <span>{title}</span>
        {selectedCount > 0 && <span className="filter__count">{selectedCount}</span>}
        <Icon name="chevronDown" size={18} className={open ? 'rot-180' : ''} />
      </button>
      {open && (
        <div className="filter__body">
          {visible.map((o) => (
            <label key={o.slug} className="check">
              <input type="checkbox" checked={o.selected} onChange={() => onToggle(o.slug)} />
              <span className="check__box"><Icon name="check" size={14} /></span>
              <span className="check__label">{o.name}</span>
              <span className="check__count">{o.count}</span>
            </label>
          ))}
          {options.length > 6 && (
            <button type="button" className="link-yellow filter__more" onClick={() => setShowAll((s) => !s)}>
              {showAll ? 'Show less' : `Show all (${options.length})`}
            </button>
          )}
        </div>
      )}
    </div>
  )
}

function PriceFilter({ min, max, range, onApply }: { min: string; max: string; range?: { minCents: number | null; maxCents: number | null }; onApply: (min: string | null, max: string | null) => void }) {
  const [from, setFrom] = useState(min)
  const [to, setTo] = useState(max)

  const submit = (e?: FormEvent) => {
    e?.preventDefault()
    onApply(from.trim() || null, to.trim() || null)
  }

  return (
    <form className="filter" onSubmit={submit}>
      <div className="filter__head is-static"><span>Price range (EUR)</span></div>
      <div className="filter__body price-range">
        <input type="number" min="0" step="0.01" inputMode="decimal" placeholder={range?.minCents != null ? (range.minCents / 100).toFixed(0) : 'Min'} value={from} onChange={(e) => setFrom(e.target.value)} onBlur={() => submit()} aria-label="Minimum price" />
        <span>–</span>
        <input type="number" min="0" step="0.01" inputMode="decimal" placeholder={range?.maxCents != null ? (range.maxCents / 100).toFixed(0) : 'Max'} value={to} onChange={(e) => setTo(e.target.value)} onBlur={() => submit()} aria-label="Maximum price" />
        <button type="submit" className="visually-hidden">Apply</button>
      </div>
      {range?.minCents != null && <div className="price-range__hint">{formatPrice(range.minCents)} – {formatPrice(range.maxCents)}</div>}
    </form>
  )
}

function Pagination({ page, pages, onChange }: { page: number; pages: number; onChange: (page: number) => void }) {
  if (pages <= 1) return null
  const numbers: (number | '…')[] = []
  for (let p = 1; p <= pages; p++) {
    if (p === 1 || p === pages || Math.abs(p - page) <= 1) numbers.push(p)
    else if (numbers[numbers.length - 1] !== '…') numbers.push('…')
  }
  return (
    <nav className="pagination" aria-label="Pages">
      <button type="button" disabled={page <= 1} onClick={() => onChange(page - 1)} aria-label="Previous page"><Icon name="chevronLeft" /></button>
      {numbers.map((n, i) =>
        n === '…' ? <span key={`gap${i}`}>…</span> : (
          <button key={n} type="button" className={n === page ? 'is-active' : ''} onClick={() => onChange(n)} aria-current={n === page ? 'page' : undefined}>{n}</button>
        ),
      )}
      <button type="button" disabled={page >= pages} onClick={() => onChange(page + 1)} aria-label="Next page"><Icon name="chevronRight" /></button>
    </nav>
  )
}
