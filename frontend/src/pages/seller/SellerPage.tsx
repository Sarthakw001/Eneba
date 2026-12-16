import { useEffect, useMemo, useState, type FormEvent } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { Link } from 'react-router-dom'
import { ApiError, assetUrl } from '../../api/client'
import { api } from '../../api/endpoints'
import type { KeyUploadResult, ProductCard, SellerOffer } from '../../api/types'
import { Breadcrumbs, EmptyState, ErrorState, Spinner } from '../../components/Feedback'
import { Icon } from '../../components/Icon'
import { centsToInput, formatDateTime, formatPrice, initials, parsePriceInput, ratingText, timeAgo } from '../../lib/format'
import { useAuth } from '../../state/auth'
import { useToast } from '../../state/toast'
import { Stat } from '../AccountPage'

/** Everything that changes stock or prices on the shop pages. */
function useRefreshShop() {
  const queryClient = useQueryClient()
  return () => {
    for (const key of ['seller', 'product', 'products', 'homepage-block', 'quote']) queryClient.invalidateQueries({ queryKey: [key] })
  }
}

/** Seller dashboard: list products, upload keys, set prices, see sales. */
export function SellerPage() {
  const { user } = useAuth()
  return (
    <div className="container page">
      <Breadcrumbs items={[{ label: 'Seller dashboard' }]} />
      {user?.seller ? <Dashboard /> : <OpenShop />}
    </div>
  )
}

function OpenShop() {
  const { setUser } = useAuth()
  const toast = useToast()
  const [name, setName] = useState('')

  const open = useMutation({
    mutationFn: () => api.seller.openShop({ name }),
    onSuccess: ({ user }) => {
      setUser(user)
      toast('Your shop is open. Now list your first product.')
    },
  })
  const fieldError = open.error instanceof ApiError ? open.error.fieldErrors.name ?? open.error.message : undefined

  return (
    <div className="open-shop">
      <div>
        <h1 className="page-title">Sell your game keys</h1>
        <ul className="open-shop__points">
          <li><Icon name="coins" size={22} /> Set your own price. Buyers see the cheapest offer first.</li>
          <li><Icon name="key" size={22} /> Paste your keys. They go on sale right away and stock updates live.</li>
          <li><Icon name="bolt" size={22} /> Keys are delivered to buyers instantly after payment.</li>
        </ul>
      </div>
      <form className="panel form-stack" onSubmit={(e: FormEvent) => { e.preventDefault(); open.mutate() }}>
        <h2 className="panel__title"><Icon name="coins" size={20} /> Open your shop</h2>
        <label className={'field' + (fieldError ? ' has-error' : '')}>
          <span className="field__label">Shop name</span>
          <input value={name} onChange={(e) => setName(e.target.value)} placeholder="e.g. Baltic Game Deals" minLength={3} maxLength={40} required />
          {fieldError ? <span className="field__error">{fieldError}</span> : <span className="field__hint">Buyers see this name next to your offers.</span>}
        </label>
        <button type="submit" className="btn btn--primary btn--big" disabled={open.isPending}>{open.isPending ? 'Opening…' : 'Open my shop'}</button>
      </form>
    </div>
  )
}

function Dashboard() {
  const [filter, setFilter] = useState('')
  const [showNew, setShowNew] = useState(false)
  // Refresh every 15 s so new sales show up while the page is open.
  const { data, error, isLoading, refetch } = useQuery({ queryKey: ['seller', 'dashboard'], queryFn: api.seller.dashboard, refetchInterval: 15_000 })

  const offers = useMemo(() => {
    const q = filter.trim().toLowerCase()
    return (data?.offers ?? []).filter((o) => !q || o.product.title.toLowerCase().includes(q))
  }, [data, filter])

  if (isLoading) return <Spinner />
  if (error || !data) return <ErrorState error={error} onRetry={() => refetch()} />

  const { seller, stats } = data
  return (
    <>
      <div className="seller-head">
        <span className="offer__avatar seller-head__avatar" style={{ background: seller.avatarColor }}>{initials(seller.name)}</span>
        <div>
          <h1 className="page-title seller-head__name">
            {seller.name}
            {seller.verified && <Icon name="checkCircle" size={22} className="text-teal" aria-label="Verified seller" />}
          </h1>
          <div className="muted">
            <Icon name="star" size={14} className="text-yellow" /> {ratingText(seller.rating)}
            {seller.reviewsCount > 0 && <> · {seller.reviewsCount.toLocaleString('en')} reviews</>}
            {!seller.verified && <> · Not verified yet (an admin can verify your shop)</>}
          </div>
        </div>
        <button type="button" className="btn btn--primary seller-head__new" onClick={() => setShowNew((s) => !s)}>
          <Icon name={showNew ? 'close' : 'plus'} size={18} /> {showNew ? 'Close' : 'List a product'}
        </button>
      </div>

      <div className="stat-cards">
        <Stat label="Keys in stock" value={stats.keysAvailable.toLocaleString('en')} />
        <Stat label="Active offers" value={String(stats.activeOffers)} />
        <Stat label="Keys sold" value={stats.keysSold.toLocaleString('en')} />
        <Stat label="Revenue" value={formatPrice(stats.revenueCents)} hint="Refunded keys are not counted" />
      </div>

      {showNew && <NewOffer listed={new Set(data.offers.map((o) => o.product.id))} onDone={() => setShowNew(false)} />}

      <section className="panel seller-offers">
        <div className="seller-offers__head">
          <h2 className="panel__title">Your offers <span className="muted">({data.offers.length})</span></h2>
          {data.offers.length > 6 && (
            <input className="input" type="search" placeholder="Find an offer…" value={filter} onChange={(e) => setFilter(e.target.value)} aria-label="Find an offer" />
          )}
        </div>
        {data.offers.length === 0 ? (
          <EmptyState icon="key" title="No offers yet">Click “List a product”, pick a game, set a price and paste your keys.</EmptyState>
        ) : (
          <div className="table-wrap">
            <table className="table">
              <thead>
                <tr><th>Product</th><th>Your price</th><th>Cheapest other</th><th className="num">Stock</th><th className="num">Sold</th><th>Status</th><th /></tr>
              </thead>
              <tbody>
                {offers.map((offer) => <OfferRow key={offer.id} offer={offer} />)}
              </tbody>
            </table>
          </div>
        )}
      </section>

      <section className="panel">
        <h2 className="panel__title"><Icon name="receipt" size={20} /> Latest sales</h2>
        {data.sales.length === 0 ? <p className="muted">No sales yet. They show up here as soon as a buyer pays.</p> : (
          <ul className="sales">
            {data.sales.map((s) => (
              <li key={s.keyId}>
                <Link to={`/product/${s.productSlug}`}>{s.productTitle}</Link>
                <span className="muted">{s.orderReference} · <span title={formatDateTime(s.soldAt)}>{timeAgo(s.soldAt)}</span></span>
                <strong className="text-teal">+{formatPrice(s.priceCents)}</strong>
              </li>
            ))}
          </ul>
        )}
      </section>
    </>
  )
}

function OfferRow({ offer }: { offer: SellerOffer }) {
  const refresh = useRefreshShop()
  const toast = useToast()
  const [editing, setEditing] = useState(false)
  const [price, setPrice] = useState(centsToInput(offer.priceCents))
  const [addingKeys, setAddingKeys] = useState(false)

  const update = useMutation({
    mutationFn: (body: { priceCents?: number; active?: boolean }) => api.seller.updateOffer(offer.id, body),
    onSuccess: (_, body) => {
      refresh()
      setEditing(false)
      if (body.active !== undefined) toast(body.active ? 'Offer is on sale again.' : 'Offer paused. Buyers cannot see it now.')
      else toast('Price updated. Buyers see the new price right away.')
    },
  })

  const savePrice = (e: FormEvent) => {
    e.preventDefault()
    const cents = parsePriceInput(price)
    if (cents !== null) update.mutate({ priceCents: cents })
  }

  const cheapest = offer.lowestOtherCents === null || offer.priceCents <= offer.lowestOtherCents
  const priceError = update.error instanceof ApiError ? update.error.fieldErrors.priceCents ?? update.error.message : null

  return (
    <>
      <tr className={offer.active ? '' : 'is-paused'}>
        <td>
          <div className="table__product">
            <img src={assetUrl(offer.product.coverUrl)} alt="" width={36} height={48} />
            <div>
              <Link to={`/product/${offer.product.slug}`} className="table__title">{offer.product.title}</Link>
              <div className="muted small">{offer.product.platform} · {offer.product.region}</div>
            </div>
          </div>
        </td>
        <td>
          {editing ? (
            <form className="inline-form" onSubmit={savePrice}>
              <span className="input-euro"><input className="input input--small" value={price} onChange={(e) => setPrice(e.target.value)} inputMode="decimal" autoFocus aria-label="New price in euro" /></span>
              <button type="submit" className="btn btn--primary btn--small" disabled={update.isPending || parsePriceInput(price) === null}>Save</button>
              <button type="button" className="link-muted" onClick={() => { setEditing(false); setPrice(centsToInput(offer.priceCents)) }}>Cancel</button>
            </form>
          ) : (
            <button type="button" className="price-edit" onClick={() => setEditing(true)} title="Change price">
              <strong>{formatPrice(offer.priceCents)}</strong> <Icon name="chevronDown" size={14} />
            </button>
          )}
          {editing && priceError && <div className="field__error">{priceError}</div>}
        </td>
        <td>
          {offer.lowestOtherCents === null ? <span className="muted">Only you</span> : (
            <span className={cheapest ? 'text-teal' : 'text-yellow'}>
              {formatPrice(offer.lowestOtherCents)} {cheapest ? <span className="small">(you are cheapest)</span> : <span className="small">(lower your price to win)</span>}
            </span>
          )}
        </td>
        <td className="num"><strong className={offer.stock === 0 ? 'text-red' : ''}>{offer.stock}</strong></td>
        <td className="num">{offer.sold}</td>
        <td>
          <button type="button" className={'switch' + (offer.active ? ' is-on' : '')} onClick={() => update.mutate({ active: !offer.active })} disabled={update.isPending} aria-pressed={offer.active}>
            <span className="switch__knob" /> {offer.active ? 'On sale' : 'Paused'}
          </button>
        </td>
        <td className="num">
          <button type="button" className="btn btn--outline btn--small" onClick={() => setAddingKeys((s) => !s)} aria-expanded={addingKeys}>
            <Icon name="plus" size={14} /> Keys
          </button>
        </td>
      </tr>
      {addingKeys && (
        <tr className="table__expand">
          <td colSpan={7}><AddKeys offerId={offer.id} onDone={() => setAddingKeys(false)} /></td>
        </tr>
      )}
    </>
  )
}

function UploadResult({ result }: { result: KeyUploadResult }) {
  const parts = [`${result.added} ${result.added === 1 ? 'key' : 'keys'} added`]
  if (result.skipped) parts.push(`${result.skipped} already uploaded before`)
  if (result.duplicatesInUpload) parts.push(`${result.duplicatesInUpload} pasted twice`)
  return (
    <div className={'alert ' + (result.invalid.length ? 'alert--error' : 'alert--info')}>
      {parts.join(', ')}.
      {result.invalid.length > 0 && <> Not valid (skipped): <code>{result.invalid.slice(0, 5).join(', ')}</code>{result.invalid.length > 5 && ` and ${result.invalid.length - 5} more`}.</>}
    </div>
  )
}

const KEY_HINT = 'One key per line, e.g. ABCDE-12345-FGHIJ. Letters, numbers and dashes only.'

function AddKeys({ offerId, onDone }: { offerId: number; onDone: () => void }) {
  const refresh = useRefreshShop()
  const [keys, setKeys] = useState('')
  const [result, setResult] = useState<KeyUploadResult | null>(null)

  const upload = useMutation({
    mutationFn: () => api.seller.addKeys(offerId, keys),
    onSuccess: (r) => {
      setResult(r)
      setKeys('')
      refresh()
      if (r.invalid.length === 0 && r.added > 0) window.setTimeout(onDone, 1500)
    },
  })
  const error = upload.error instanceof ApiError ? upload.error.fieldErrors.keys ?? upload.error.message : null

  return (
    <form className="add-keys" onSubmit={(e: FormEvent) => { e.preventDefault(); upload.mutate() }}>
      <label className={'field' + (error ? ' has-error' : '')}>
        <span className="field__label">Paste new keys</span>
        <textarea rows={4} value={keys} onChange={(e) => setKeys(e.target.value)} placeholder={'ABCDE-12345-FGHIJ\nKLMNO-67890-PQRST'} spellCheck={false} />
        {error ? <span className="field__error">{error}</span> : <span className="field__hint">{KEY_HINT}</span>}
      </label>
      {result && <UploadResult result={result} />}
      <div className="add-keys__actions">
        <button type="submit" className="btn btn--primary btn--small" disabled={upload.isPending || keys.trim() === ''}>{upload.isPending ? 'Uploading…' : 'Upload keys'}</button>
        <button type="button" className="link-muted" onClick={onDone}>Close</button>
      </div>
    </form>
  )
}

/** Pick a product from the catalog (with the normal typo-tolerant search), set a price, paste keys. */
function NewOffer({ listed, onDone }: { listed: Set<number>; onDone: () => void }) {
  const refresh = useRefreshShop()
  const toast = useToast()
  const [query, setQuery] = useState('')
  const [debounced, setDebounced] = useState('')
  const [product, setProduct] = useState<ProductCard | null>(null)
  const [price, setPrice] = useState('')
  const [keys, setKeys] = useState('')

  useEffect(() => {
    const t = window.setTimeout(() => setDebounced(query.trim()), 250)
    return () => window.clearTimeout(t)
  }, [query])

  const { data: found, isFetching } = useQuery({
    queryKey: ['seller', 'product-search', debounced],
    queryFn: ({ signal }) => api.suggest(debounced, signal),
    enabled: debounced.length >= 2 && !product,
  })

  const create = useMutation({
    mutationFn: () => api.seller.createOffer({ productId: product!.id, priceCents: parsePriceInput(price) ?? 0, keys }),
    onSuccess: (r) => {
      refresh()
      toast(`Listed ${product!.title} with ${r.added} ${r.added === 1 ? 'key' : 'keys'}.`, { to: `/product/${product!.slug}`, label: 'View' })
      onDone()
    },
  })
  const errors = create.error instanceof ApiError ? create.error.fieldErrors : {}
  const otherError = create.error instanceof ApiError && Object.keys(errors).length === 0 ? create.error.message : null

  return (
    <section className="panel new-offer">
      <h2 className="panel__title"><Icon name="plus" size={20} /> List a product</h2>
      {!product ? (
        <div className="field">
          <span className="field__label">1. Find the product</span>
          <input className="input" type="search" value={query} onChange={(e) => setQuery(e.target.value)} placeholder="Type a game, gift card or subscription…" autoFocus />
          {isFetching && <span className="field__hint">Searching…</span>}
          {found && debounced.length >= 2 && (
            <ul className="pick-list">
              {found.items.length === 0 && <li className="muted">Nothing found{found.didYouMean && <> — did you mean <button type="button" className="link-yellow" onClick={() => setQuery(found.didYouMean!)}>{found.didYouMean}</button>?</>}</li>}
              {found.items.map((p) => (
                <li key={p.id}>
                  <button type="button" onClick={() => { setProduct(p); if (p.priceCents) setPrice(centsToInput(Math.max(10, p.priceCents - 10))) }} disabled={listed.has(p.id)}>
                    <img src={assetUrl(p.coverUrl)} alt="" width={30} height={40} />
                    <span>{p.title}</span>
                    <span className="muted small">{listed.has(p.id) ? 'Already listed' : p.priceCents ? `from ${formatPrice(p.priceCents)}` : 'No offers yet'}</span>
                  </button>
                </li>
              ))}
            </ul>
          )}
        </div>
      ) : (
        <form className="form-stack" onSubmit={(e: FormEvent) => { e.preventDefault(); create.mutate() }}>
          <div className="picked">
            <img src={assetUrl(product.coverUrl)} alt="" width={45} height={60} />
            <div>
              <strong>{product.title}</strong>
              <div className="muted small">{product.priceCents ? `Cheapest now: ${formatPrice(product.priceCents)}` : 'No other sellers yet'} · Normal price {formatPrice(product.msrpCents)}</div>
            </div>
            <button type="button" className="link-muted" onClick={() => setProduct(null)}>Change</button>
          </div>
          <label className={'field field--narrow' + (errors.priceCents ? ' has-error' : '')}>
            <span className="field__label">2. Your price (€)</span>
            <input value={price} onChange={(e) => setPrice(e.target.value)} inputMode="decimal" placeholder="12.99" required />
            {errors.priceCents ? <span className="field__error">{errors.priceCents}</span> : <span className="field__hint">Be the cheapest to become the featured offer.</span>}
          </label>
          <label className={'field' + (errors.keys ? ' has-error' : '')}>
            <span className="field__label">3. Paste your keys</span>
            <textarea rows={5} value={keys} onChange={(e) => setKeys(e.target.value)} placeholder={'ABCDE-12345-FGHIJ\nKLMNO-67890-PQRST'} spellCheck={false} />
            {errors.keys ? <span className="field__error">{errors.keys}</span> : <span className="field__hint">{KEY_HINT} You can add more keys later.</span>}
          </label>
          {otherError && <div className="alert alert--error">{otherError}</div>}
          <button type="submit" className="btn btn--primary" disabled={create.isPending || parsePriceInput(price) === null}>{create.isPending ? 'Listing…' : 'Put on sale'}</button>
        </form>
      )}
    </section>
  )
}
