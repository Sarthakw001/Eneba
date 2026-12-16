import { useEffect, useState, type FormEvent, type ReactNode } from 'react'
import { keepPreviousData, useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { Link } from 'react-router-dom'
import { ApiError, assetUrl } from '../../api/client'
import { api } from '../../api/endpoints'
import type { AdminMeta, AdminProduct } from '../../api/types'
import { ErrorState, Spinner } from '../../components/Feedback'
import { Icon } from '../../components/Icon'
import { centsToInput, formatPrice, parsePriceInput } from '../../lib/format'
import { useToast } from '../../state/toast'

/** Catalog changes affect the store, search, homepage rails and product pages. */
function useRefreshCatalog() {
  const queryClient = useQueryClient()
  return () => {
    for (const key of ['admin', 'products', 'product', 'homepage-block', 'navigation']) queryClient.invalidateQueries({ queryKey: [key] })
  }
}

export function ProductsTab() {
  const [query, setQuery] = useState('')
  const [debounced, setDebounced] = useState('')
  const [status, setStatus] = useState<'all' | 'active' | 'hidden'>('all')
  const [page, setPage] = useState(1)
  // null = list, 0 = new product, id = edit that product
  const [editing, setEditing] = useState<number | null>(null)
  const refresh = useRefreshCatalog()
  const toast = useToast()

  useEffect(() => {
    const t = window.setTimeout(() => { setDebounced(query.trim()); setPage(1) }, 250)
    return () => window.clearTimeout(t)
  }, [query])

  const meta = useQuery({ queryKey: ['admin', 'meta'], queryFn: api.admin.meta, staleTime: 10 * 60_000 })
  const list = useQuery({
    queryKey: ['admin', 'products', debounced, status, page],
    queryFn: () => api.admin.products(debounced, status, page),
    placeholderData: keepPreviousData,
  })

  const toggle = useMutation({
    mutationFn: ({ id, active }: { id: number; active: boolean }) => api.admin.setProductActive(id, active),
    onSuccess: ({ product }) => {
      refresh()
      toast(product.active ? `${product.title} is visible again.` : `${product.title} is hidden from the shop.`)
    },
  })

  if (editing !== null && meta.data) {
    return <ProductForm meta={meta.data} productId={editing || null} onClose={() => setEditing(null)} />
  }

  return (
    <section className="panel">
      <div className="toolbar">
        <h2 className="panel__title">Products {list.data && <span className="muted">({list.data.total})</span>}</h2>
        <input className="input" type="search" placeholder="Search by title…" value={query} onChange={(e) => setQuery(e.target.value)} aria-label="Search products" />
        <div className="segmented" role="group" aria-label="Show">
          {(['all', 'active', 'hidden'] as const).map((s) => (
            <button key={s} type="button" className={status === s ? 'is-active' : ''} onClick={() => { setStatus(s); setPage(1) }}>{s === 'all' ? 'All' : s === 'active' ? 'On sale' : 'Hidden'}</button>
          ))}
        </div>
        <button type="button" className="btn btn--primary" onClick={() => setEditing(0)} disabled={!meta.data}><Icon name="plus" size={18} /> New product</button>
      </div>

      {list.isLoading ? <Spinner /> : list.error || !list.data ? <ErrorState error={list.error} onRetry={() => list.refetch()} /> : (
        <>
          <div className="table-wrap">
            <table className="table">
              <thead><tr><th>Product</th><th>Type</th><th className="num">Retail</th><th className="num">From</th><th className="num">Offers</th><th className="num">Stock</th><th>Visible</th><th /></tr></thead>
              <tbody>
                {list.data.items.length === 0 && <tr><td colSpan={8} className="muted">No products found.</td></tr>}
                {list.data.items.map((p) => (
                  <tr key={p.id} className={p.active ? '' : 'is-paused'}>
                    <td>
                      <div className="table__product">
                        <img src={assetUrl(p.coverUrl)} alt="" width={36} height={48} />
                        <div>
                          {p.active ? <Link to={`/product/${p.slug}`} className="table__title">{p.title}</Link> : <span className="table__title">{p.title}</span>}
                          <div className="muted small">{p.platform} · {p.region}</div>
                        </div>
                      </div>
                    </td>
                    <td className="muted">{p.type.replace('_', ' ')}</td>
                    <td className="num">{formatPrice(p.msrpCents)}</td>
                    <td className="num">{formatPrice(p.minPriceCents)}</td>
                    <td className="num">{p.offers}</td>
                    <td className="num">{p.stock}</td>
                    <td>
                      <button type="button" className={'switch' + (p.active ? ' is-on' : '')} aria-pressed={p.active} disabled={toggle.isPending} onClick={() => toggle.mutate({ id: p.id, active: !p.active })}>
                        <span className="switch__knob" /> {p.active ? 'Shown' : 'Hidden'}
                      </button>
                    </td>
                    <td className="num"><button type="button" className="btn btn--outline btn--small" onClick={() => setEditing(p.id)}>Edit</button></td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
          {list.data.pages > 1 && (
            <div className="pager">
              <button type="button" className="btn btn--outline btn--small" disabled={page <= 1} onClick={() => setPage(page - 1)}><Icon name="chevronLeft" size={16} /> Back</button>
              <span className="muted">Page {list.data.page} of {list.data.pages}</span>
              <button type="button" className="btn btn--outline btn--small" disabled={page >= list.data.pages} onClick={() => setPage(page + 1)}>Next <Icon name="chevronRight" size={16} /></button>
            </div>
          )}
        </>
      )}
    </section>
  )
}

const EMPTY: AdminProduct = {
  title: '', gameGroup: '', type: 'game', description: '', platform: 'steam', region: 'global', genres: [],
  msrpCents: 0, developer: '', publisher: '', releaseDate: '', popularity: 100, searchAliases: '',
}

function ProductForm({ meta, productId, onClose }: { meta: AdminMeta; productId: number | null; onClose: () => void }) {
  const loaded = useQuery({ queryKey: ['admin', 'product', productId], queryFn: () => api.admin.product(productId!), enabled: productId !== null })

  if (productId !== null && loaded.isLoading) return <Spinner />
  if (productId !== null && (loaded.error || !loaded.data)) return <ErrorState error={loaded.error} onRetry={() => loaded.refetch()} />

  return <ProductFields meta={meta} initial={loaded.data?.product ?? EMPTY} onClose={onClose} />
}

function ProductFields({ meta, initial, onClose }: { meta: AdminMeta; initial: AdminProduct; onClose: () => void }) {
  const refresh = useRefreshCatalog()
  const toast = useToast()
  const [form, setForm] = useState<AdminProduct>({ ...initial, developer: initial.developer ?? '', publisher: initial.publisher ?? '', releaseDate: initial.releaseDate ?? '', searchAliases: initial.searchAliases ?? '' })
  const [price, setPrice] = useState(initial.msrpCents ? centsToInput(initial.msrpCents) : '')
  const set = <K extends keyof AdminProduct>(key: K, value: AdminProduct[K]) => setForm((f) => ({ ...f, [key]: value }))

  const save = useMutation({
    mutationFn: () => {
      const body = { ...form, msrpCents: parsePriceInput(price) ?? -1 }
      return initial.id ? api.admin.updateProduct(initial.id, body) : api.admin.createProduct(body)
    },
    onSuccess: ({ product }) => {
      refresh()
      toast(initial.id ? 'Product saved.' : 'Product created. Sellers can list it now.', { to: `/product/${product.slug}`, label: 'View' })
      onClose()
    },
  })
  const errors = save.error instanceof ApiError ? save.error.fieldErrors : {}
  const otherError = save.error instanceof ApiError && Object.keys(errors).length === 0 ? save.error.message : null

  const field = (key: keyof AdminProduct | 'msrpCents', label: string, input: ReactNode, hint?: string) => (
    <label className={'field' + (errors[key] ? ' has-error' : '')}>
      <span className="field__label">{label}</span>
      {input}
      {errors[key] ? <span className="field__error">{errors[key]}</span> : hint && <span className="field__hint">{hint}</span>}
    </label>
  )

  return (
    <form className="panel form-stack product-form" onSubmit={(e: FormEvent) => { e.preventDefault(); save.mutate() }}>
      <div className="toolbar">
        <h2 className="panel__title">{initial.id ? `Edit: ${initial.title}` : 'New product'}</h2>
        <button type="button" className="link-muted" onClick={onClose}><Icon name="chevronLeft" size={16} /> Back to list</button>
      </div>

      {field('title', 'Title', <input value={form.title} onChange={(e) => set('title', e.target.value)} placeholder="Hades II (PC) Steam Key GLOBAL" required />,
        'Use the shop style: name (platform) key type REGION.')}

      <div className="form-row form-row--3">
        {field('type', 'Type', <select value={form.type} onChange={(e) => set('type', e.target.value)}>{meta.types.map((t) => <option key={t.slug} value={t.slug}>{t.name}</option>)}</select>)}
        {field('platform', 'Platform', <select value={form.platform} onChange={(e) => set('platform', e.target.value)}>{meta.platforms.map((t) => <option key={t.slug} value={t.slug}>{t.name}</option>)}</select>)}
        {field('region', 'Region', <select value={form.region} onChange={(e) => set('region', e.target.value)}>{meta.regions.map((t) => <option key={t.slug} value={t.slug}>{t.name}</option>)}</select>)}
      </div>

      <div className="field">
        <span className="field__label">Genres</span>
        <div className="check-chips">
          {meta.genres.map((g) => (
            <label key={g.slug} className={'check-chip' + (form.genres.includes(g.slug) ? ' is-on' : '')}>
              <input type="checkbox" checked={form.genres.includes(g.slug)} onChange={(e) => set('genres', e.target.checked ? [...form.genres, g.slug] : form.genres.filter((x) => x !== g.slug))} />
              {g.name}
            </label>
          ))}
        </div>
        {errors.genres && <span className="field__error">{errors.genres}</span>}
      </div>

      <div className="form-row form-row--3">
        {field('msrpCents', 'Retail price (€)', <input value={price} onChange={(e) => setPrice(e.target.value)} inputMode="decimal" placeholder="29.99" required />, 'Discounts are counted from this price.')}
        {field('releaseDate', 'Release date', <input type="date" value={form.releaseDate ?? ''} onChange={(e) => set('releaseDate', e.target.value)} />)}
        {field('popularity', 'Popularity', <input type="number" min={0} max={100000} value={form.popularity} onChange={(e) => set('popularity', Number(e.target.value))} />, 'Higher shows earlier in "Popular".')}
      </div>

      <div className="form-row">
        {field('developer', 'Developer', <input value={form.developer ?? ''} onChange={(e) => set('developer', e.target.value)} />)}
        {field('publisher', 'Publisher', <input value={form.publisher ?? ''} onChange={(e) => set('publisher', e.target.value)} />)}
      </div>

      <div className="form-row">
        {field('searchAliases', 'Other search words', <input value={form.searchAliases ?? ''} onChange={(e) => set('searchAliases', e.target.value)} placeholder="e.g. gta5 gtav" />, 'Short names people type in search.')}
        {field('gameGroup', 'Edition group', <input value={form.gameGroup} onChange={(e) => set('gameGroup', e.target.value)} placeholder="filled in from the title" />, 'Products with the same group show as "Other editions".')}
      </div>

      {field('description', 'Description', <textarea rows={5} value={form.description} onChange={(e) => set('description', e.target.value)} required />)}

      {otherError && <div className="alert alert--error">{otherError}</div>}
      <div className="form-actions">
        <button type="submit" className="btn btn--primary" disabled={save.isPending}>{save.isPending ? 'Saving…' : initial.id ? 'Save changes' : 'Create product'}</button>
        <button type="button" className="btn btn--outline" onClick={onClose}>Cancel</button>
      </div>
    </form>
  )
}
