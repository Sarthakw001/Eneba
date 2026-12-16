import { useState, type FormEvent, type ReactNode } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { ApiError, assetUrl } from '../../api/client'
import { api } from '../../api/endpoints'
import type { AdminBanner, AdminBlock } from '../../api/types'
import { ErrorState, Spinner } from '../../components/Feedback'
import { Icon } from '../../components/Icon'
import { formatDateTime } from '../../lib/format'
import { useToast } from '../../state/toast'

/** The homepage is built from these rows, so every change shows on the homepage at once. */
function useRefreshHomepage() {
  const queryClient = useQueryClient()
  return () => {
    for (const key of ['admin', 'homepage', 'homepage-block']) queryClient.invalidateQueries({ queryKey: [key] })
  }
}

export function HomepageTab() {
  return (
    <>
      <p className="muted panel__intro">
        <Icon name="window" size={16} /> The homepage is put together from these blocks and banners. Changes are live right away.
      </p>
      <BlocksPanel />
      <BannersPanel />
    </>
  )
}

// ---------- Blocks ----------

function BlocksPanel() {
  const refresh = useRefreshHomepage()
  const toast = useToast()
  const [editing, setEditing] = useState<number | null>(null)
  const [adding, setAdding] = useState(false)
  const { data, error, isLoading, refetch } = useQuery({ queryKey: ['admin', 'blocks'], queryFn: api.admin.blocks })

  const update = useMutation({
    mutationFn: ({ id, body }: { id: number; body: Partial<AdminBlock> }) => api.admin.updateBlock(id, body),
    onSuccess: () => refresh(),
  })
  const remove = useMutation({
    mutationFn: (id: number) => api.admin.deleteBlock(id),
    onSuccess: () => { refresh(); toast('Block removed from the homepage.') },
  })

  if (isLoading) return <Spinner />
  if (error || !data) return <ErrorState error={error} onRetry={() => refetch()} />

  const blocks = data.blocks
  const keep = (b: AdminBlock) => ({ title: b.title, viewAllUrl: b.viewAllUrl, enabled: b.enabled, settings: b.settings, position: b.position })

  // Swap the position of two neighbours.
  const move = async (index: number, dir: -1 | 1) => {
    const a = blocks[index]
    const b = blocks[index + dir]
    if (!b) return
    await update.mutateAsync({ id: a.id, body: { ...keep(a), position: b.position } })
    await update.mutateAsync({ id: b.id, body: { ...keep(b), position: a.position } })
  }

  return (
    <section className="panel">
      <div className="toolbar">
        <h2 className="panel__title">Homepage blocks</h2>
        <button type="button" className="btn btn--primary btn--small" onClick={() => setAdding((a) => !a)}><Icon name={adding ? 'close' : 'plus'} size={16} /> {adding ? 'Close' : 'Add block'}</button>
      </div>
      {adding && <NewBlock onDone={() => setAdding(false)} />}

      <ol className="blocks">
        {blocks.map((b, i) => (
          <li key={b.id} className={'block-row' + (b.enabled ? '' : ' is-paused')}>
            <div className="block-row__main">
              <div className="block-row__order">
                <button type="button" className="icon-btn icon-btn--small" onClick={() => move(i, -1)} disabled={i === 0 || update.isPending} aria-label="Move up"><Icon name="chevronDown" size={16} className="rot-180" /></button>
                <button type="button" className="icon-btn icon-btn--small" onClick={() => move(i, 1)} disabled={i === blocks.length - 1 || update.isPending} aria-label="Move down"><Icon name="chevronDown" size={16} /></button>
              </div>
              <div className="block-row__info">
                <strong>{b.title ?? <span className="muted">(no title)</span>}</strong>
                <div className="muted small"><code>{b.blockKey}</code> · {b.provider.replace(/_/g, ' ')} · shown as {b.display.replace('_', ' ')}</div>
              </div>
              <button type="button" className={'switch' + (b.enabled ? ' is-on' : '')} aria-pressed={b.enabled} disabled={update.isPending} onClick={() => update.mutate({ id: b.id, body: { ...keep(b), enabled: !b.enabled } })}>
                <span className="switch__knob" /> {b.enabled ? 'Shown' : 'Hidden'}
              </button>
              <button type="button" className="btn btn--outline btn--small" onClick={() => setEditing(editing === b.id ? null : b.id)}>{editing === b.id ? 'Close' : 'Edit'}</button>
            </div>
            {editing === b.id && <BlockEditor block={b} onDone={() => setEditing(null)} onDelete={() => remove.mutate(b.id)} />}
          </li>
        ))}
      </ol>
    </section>
  )
}

function BlockEditor({ block, onDone, onDelete }: { block: AdminBlock; onDone: () => void; onDelete: () => void }) {
  const refresh = useRefreshHomepage()
  const toast = useToast()
  const [title, setTitle] = useState(block.title ?? '')
  const [viewAllUrl, setViewAllUrl] = useState(block.viewAllUrl ?? '')
  const [settings, setSettings] = useState(JSON.stringify(block.settings, null, 2))
  const [jsonError, setJsonError] = useState<string | null>(null)
  const [confirmDelete, setConfirmDelete] = useState(false)

  const save = useMutation({
    mutationFn: (parsed: Record<string, unknown>) => api.admin.updateBlock(block.id, { title, viewAllUrl, enabled: block.enabled, position: block.position, settings: parsed }),
    onSuccess: () => { refresh(); toast('Block saved. Check the homepage.', { to: '/', label: 'Open' }); onDone() },
  })
  const errors = save.error instanceof ApiError ? save.error.fieldErrors : {}

  const submit = (e: FormEvent) => {
    e.preventDefault()
    try {
      const parsed = settings.trim() === '' ? {} : JSON.parse(settings)
      setJsonError(null)
      save.mutate(parsed)
    } catch {
      setJsonError('This is not valid JSON. Example: {"limit": 10}')
    }
  }

  return (
    <form className="block-editor form-stack" onSubmit={submit}>
      <div className="form-row">
        <label className={'field' + (errors.title ? ' has-error' : '')}>
          <span className="field__label">Title</span>
          <input value={title} onChange={(e) => setTitle(e.target.value)} />
          {errors.title && <span className="field__error">{errors.title}</span>}
        </label>
        <label className={'field' + (errors.viewAllUrl ? ' has-error' : '')}>
          <span className="field__label">"View all" link</span>
          <input value={viewAllUrl} onChange={(e) => setViewAllUrl(e.target.value)} placeholder="/store?sort=discount" />
          {errors.viewAllUrl ? <span className="field__error">{errors.viewAllUrl}</span> : <span className="field__hint">Optional. A link inside the shop.</span>}
        </label>
      </div>
      <label className={'field' + (jsonError || errors.settings ? ' has-error' : '')}>
        <span className="field__label">Settings (JSON)</span>
        <textarea rows={4} value={settings} onChange={(e) => setSettings(e.target.value)} spellCheck={false} className="mono" />
        {jsonError || errors.settings ? <span className="field__error">{jsonError ?? errors.settings}</span> : <span className="field__hint">{SETTINGS_HINT[block.provider] ?? 'Extra options for this block.'}</span>}
      </label>
      <div className="form-actions">
        <button type="submit" className="btn btn--primary btn--small" disabled={save.isPending}>Save block</button>
        {confirmDelete ? (
          <span className="key__confirm">Remove this block?
            <button type="button" className="btn btn--outline btn--small" onClick={onDelete}>Yes, remove</button>
            <button type="button" className="link-muted" onClick={() => setConfirmDelete(false)}>No</button>
          </span>
        ) : (
          <button type="button" className="link-muted" onClick={() => setConfirmDelete(true)}><Icon name="trash" size={16} /> Remove</button>
        )}
      </div>
    </form>
  )
}

const SETTINGS_HINT: Record<string, string> = {
  best_sellers: 'limit = how many products, days = count sales of the last N days.',
  deals: 'limit = how many, minDiscountPercent = smallest discount to show, type = list of product types.',
  new_releases: 'limit = how many products.',
  trending_searches: 'limit = how many search chips, days = count searches of the last N days.',
  collection: 'Pick products with filters, e.g. {"type": ["gift_card"], "platform": ["steam"], "limit": 10}.',
}

function NewBlock({ onDone }: { onDone: () => void }) {
  const refresh = useRefreshHomepage()
  const toast = useToast()
  const meta = useQuery({ queryKey: ['admin', 'meta'], queryFn: api.admin.meta, staleTime: 10 * 60_000 })
  const [blockKey, setBlockKey] = useState('')
  const [provider, setProvider] = useState('')
  const [title, setTitle] = useState('')

  const create = useMutation({
    mutationFn: () => api.admin.createBlock({ blockKey, provider, title, enabled: true, settings: {} }),
    onSuccess: () => { refresh(); toast('Block added at the bottom of the homepage.'); onDone() },
  })
  const errors = create.error instanceof ApiError ? create.error.fieldErrors : {}

  return (
    <form className="block-editor form-stack" onSubmit={(e: FormEvent) => { e.preventDefault(); create.mutate() }}>
      <div className="form-row form-row--3">
        <label className={'field' + (errors.provider ? ' has-error' : '')}>
          <span className="field__label">Block type</span>
          <select value={provider} onChange={(e) => setProvider(e.target.value)} required>
            <option value="">Pick one…</option>
            {meta.data?.providers.map((p) => <option key={p.name} value={p.name}>{p.name.replace(/_/g, ' ')} ({p.display.replace('_', ' ')})</option>)}
          </select>
          {errors.provider && <span className="field__error">{errors.provider}</span>}
        </label>
        <label className={'field' + (errors.blockKey ? ' has-error' : '')}>
          <span className="field__label">Key</span>
          <input value={blockKey} onChange={(e) => setBlockKey(e.target.value.toLowerCase())} placeholder="e.g. xbox-deals" required />
          {errors.blockKey ? <span className="field__error">{errors.blockKey}</span> : <span className="field__hint">Lowercase letters, numbers, dashes.</span>}
        </label>
        <label className="field">
          <span className="field__label">Title</span>
          <input value={title} onChange={(e) => setTitle(e.target.value)} placeholder="Xbox deals" />
        </label>
      </div>
      <div className="form-actions">
        <button type="submit" className="btn btn--primary btn--small" disabled={create.isPending}>Add block</button>
      </div>
    </form>
  )
}

// ---------- Banners ----------

function slugify(text: string): string {
  return text.toLowerCase().normalize('NFKD').replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '').slice(0, 50) || 'banner'
}

const NEW_BANNER: AdminBanner = { placement: 'main', title: '', subtitle: '', ctaLabel: 'Shop now', ctaUrl: '/store', imageUrl: '', position: 0, active: true, startsAt: null, endsAt: null }

function BannersPanel() {
  const refresh = useRefreshHomepage()
  const toast = useToast()
  const [editing, setEditing] = useState<AdminBanner | null>(null)
  const { data, error, isLoading, refetch } = useQuery({ queryKey: ['admin', 'banners'], queryFn: api.admin.banners })

  const remove = useMutation({
    mutationFn: (id: number) => api.admin.deleteBanner(id),
    onSuccess: () => { refresh(); toast('Banner deleted.') },
  })

  if (isLoading) return <Spinner />
  if (error || !data) return <ErrorState error={error} onRetry={() => refetch()} />

  return (
    <section className="panel">
      <div className="toolbar">
        <h2 className="panel__title">Banners</h2>
        <button type="button" className="btn btn--primary btn--small" onClick={() => setEditing(editing ? null : NEW_BANNER)}><Icon name={editing ? 'close' : 'plus'} size={16} /> {editing ? 'Close' : 'New banner'}</button>
      </div>
      {editing && <BannerForm key={editing.id ?? 'new'} initial={editing} onDone={() => setEditing(null)} />}

      <div className="banner-list">
        {data.banners.map((b) => (
          <div key={b.id} className={'banner-card' + (b.active ? '' : ' is-paused')}>
            <img src={assetUrl(b.previewUrl ?? b.imageUrl)} alt="" />
            <div className="banner-card__body">
              <div className="banner-card__tags">
                <span className="tag">{b.placement === 'main' ? 'Big slider' : 'Side tile'}</span>
                <span className="muted small">#{b.position}</span>
                {!b.active && <span className="tag tag--muted">Off</span>}
                {(b.startsAt || b.endsAt) && <span className="muted small"><Icon name="clock" size={12} /> {b.startsAt ? formatDateTime(b.startsAt) : '…'} → {b.endsAt ? formatDateTime(b.endsAt) : '…'}</span>}
              </div>
              <strong>{b.title}</strong>
              <span className="muted small">{b.subtitle}</span>
              <span className="small">Button: “{b.ctaLabel}” → <code>{b.ctaUrl}</code></span>
            </div>
            <div className="banner-card__actions">
              <button type="button" className="btn btn--outline btn--small" onClick={() => setEditing(b)}>Edit</button>
              <DeleteButton onConfirm={() => remove.mutate(b.id!)} />
            </div>
          </div>
        ))}
      </div>
    </section>
  )
}

function DeleteButton({ onConfirm }: { onConfirm: () => void }) {
  const [sure, setSure] = useState(false)
  return sure ? (
    <span className="key__confirm">
      <button type="button" className="btn btn--outline btn--small" onClick={onConfirm}>Yes, delete</button>
      <button type="button" className="link-muted" onClick={() => setSure(false)}>No</button>
    </span>
  ) : (
    <button type="button" className="icon-btn icon-btn--small" onClick={() => setSure(true)} aria-label="Delete banner"><Icon name="trash" size={16} /></button>
  )
}

function BannerForm({ initial, onDone }: { initial: AdminBanner; onDone: () => void }) {
  const refresh = useRefreshHomepage()
  const toast = useToast()
  const [form, setForm] = useState<AdminBanner>(initial)
  const set = <K extends keyof AdminBanner>(key: K, value: AdminBanner[K]) => setForm((f) => ({ ...f, [key]: value }))
  // New banners get generated art named after the title, unless an image is typed in.
  const imageUrl = form.imageUrl || `/media/banners/${slugify(form.title)}.svg`

  const save = useMutation({
    mutationFn: () => api.admin.saveBanner({ ...form, imageUrl, startsAt: form.startsAt || null, endsAt: form.endsAt || null }),
    onSuccess: () => { refresh(); toast(initial.id ? 'Banner saved.' : 'Banner added to the homepage.', { to: '/', label: 'Open' }); onDone() },
  })
  const errors = save.error instanceof ApiError ? save.error.fieldErrors : {}

  const field = (key: keyof AdminBanner, label: string, input: ReactNode, hint?: string) => (
    <label className={'field' + (errors[key] ? ' has-error' : '')}>
      <span className="field__label">{label}</span>
      {input}
      {errors[key] ? <span className="field__error">{errors[key]}</span> : hint && <span className="field__hint">{hint}</span>}
    </label>
  )

  return (
    <form className="block-editor form-stack" onSubmit={(e: FormEvent) => { e.preventDefault(); save.mutate() }}>
      <div className="banner-form">
        <div className="form-stack">
          <div className="form-row">
            {field('title', 'Title', <input value={form.title} onChange={(e) => set('title', e.target.value)} required maxLength={120} />)}
            {field('placement', 'Where', (
              <select value={form.placement} onChange={(e) => set('placement', e.target.value as AdminBanner['placement'])}>
                <option value="main">Big slider</option>
                <option value="side">Side tile</option>
              </select>
            ))}
          </div>
          {field('subtitle', 'Subtitle', <input value={form.subtitle} onChange={(e) => set('subtitle', e.target.value)} maxLength={255} />)}
          <div className="form-row">
            {field('ctaLabel', 'Button text', <input value={form.ctaLabel} onChange={(e) => set('ctaLabel', e.target.value)} required maxLength={40} />)}
            {field('ctaUrl', 'Button link', <input value={form.ctaUrl} onChange={(e) => set('ctaUrl', e.target.value)} required placeholder="/store?sort=discount" />, 'A link inside the shop.')}
          </div>
          <div className="form-row form-row--3">
            {field('position', 'Order', <input type="number" value={form.position} onChange={(e) => set('position', Number(e.target.value))} />, 'Lower shows first.')}
            {field('startsAt', 'Starts', <input type="datetime-local" value={form.startsAt ?? ''} onChange={(e) => set('startsAt', e.target.value)} />, 'Optional (UTC)')}
            {field('endsAt', 'Ends', <input type="datetime-local" value={form.endsAt ?? ''} onChange={(e) => set('endsAt', e.target.value)} />, 'Optional (UTC)')}
          </div>
          {field('imageUrl', 'Image', <input value={form.imageUrl} onChange={(e) => set('imageUrl', e.target.value)} placeholder={imageUrl} />, 'Leave empty to use generated art, or paste an https:// image link.')}
          <label className="checkline">
            <input type="checkbox" checked={form.active} onChange={(e) => set('active', e.target.checked)} /> Show this banner
          </label>
        </div>
        <div className="banner-form__preview" aria-label="Preview">
          <img src={assetUrl(imageUrl)} alt="" />
          <div className="banner-form__text">
            <strong>{form.title || 'Banner title'}</strong>
            <span>{form.subtitle}</span>
            <span className="btn btn--primary btn--small">{form.ctaLabel || 'Button'}</span>
          </div>
        </div>
      </div>
      <div className="form-actions">
        <button type="submit" className="btn btn--primary btn--small" disabled={save.isPending}>{save.isPending ? 'Saving…' : initial.id ? 'Save banner' : 'Add banner'}</button>
        <button type="button" className="link-muted" onClick={onDone}>Cancel</button>
      </div>
    </form>
  )
}
