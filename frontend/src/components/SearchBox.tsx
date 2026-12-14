import { useEffect, useRef, useState, type FormEvent, type KeyboardEvent } from 'react'
import { useQuery } from '@tanstack/react-query'
import { Link, useLocation, useNavigate, useSearchParams } from 'react-router-dom'
import { api } from '../api/endpoints'
import { assetUrl } from '../api/client'
import { formatPrice } from '../lib/format'
import { useDebouncedValue } from '../lib/useDebouncedValue'
import { Icon } from './Icon'

/**
 * Search box in the header, available on every page.
 * Shows suggestions while typing (the API handles typos and partial names).
 * Enter opens the full results in the store.
 */
export function SearchBox() {
  const navigate = useNavigate()
  const location = useLocation()
  const [params] = useSearchParams()
  const inputRef = useRef<HTMLInputElement>(null)
  const [value, setValue] = useState('')
  const [open, setOpen] = useState(false)
  const [highlight, setHighlight] = useState(-1)
  const debounced = useDebouncedValue(value.trim(), 180)

  // Show the current store search in the box; clear it on other pages.
  // (Updating state during render when the URL changes is React's recommended way to sync with props.)
  const urlQuery = location.pathname === '/store' ? (params.get('q') ?? '') : ''
  const urlKey = location.pathname + '|' + urlQuery
  const [syncedKey, setSyncedKey] = useState(urlKey)
  if (syncedKey !== urlKey) {
    setSyncedKey(urlKey)
    setValue(urlQuery)
  }

  // Press "/" anywhere to jump to search.
  useEffect(() => {
    const onKey = (e: globalThis.KeyboardEvent) => {
      const target = e.target as HTMLElement
      if (e.key === '/' && !['INPUT', 'TEXTAREA', 'SELECT'].includes(target.tagName)) {
        e.preventDefault()
        inputRef.current?.focus()
      }
    }
    window.addEventListener('keydown', onKey)
    return () => window.removeEventListener('keydown', onKey)
  }, [])

  const { data, isFetching } = useQuery({
    queryKey: ['suggest', debounced],
    queryFn: ({ signal }) => api.suggest(debounced, signal),
    enabled: debounced.length >= 2,
    staleTime: 60_000,
    placeholderData: (prev) => prev,
  })

  const items = debounced.length >= 2 ? (data?.items ?? []) : []
  const showDropdown = open && value.trim().length >= 2

  const goToResults = (q: string) => {
    setOpen(false)
    inputRef.current?.blur()
    navigate(q ? `/store?q=${encodeURIComponent(q)}` : '/store')
  }

  const onSubmit = (e: FormEvent) => {
    e.preventDefault()
    if (highlight >= 0 && items[highlight]) {
      setOpen(false)
      navigate(`/product/${items[highlight].slug}`)
    } else {
      goToResults(value.trim())
    }
  }

  const onKeyDown = (e: KeyboardEvent<HTMLInputElement>) => {
    if (e.key === 'ArrowDown') {
      e.preventDefault()
      setOpen(true)
      setHighlight((h) => Math.min(items.length - 1, h + 1))
    } else if (e.key === 'ArrowUp') {
      e.preventDefault()
      setHighlight((h) => Math.max(-1, h - 1))
    } else if (e.key === 'Escape') {
      setOpen(false)
      inputRef.current?.blur()
    }
  }

  return (
    <form className="search" role="search" onSubmit={onSubmit} onBlur={(e) => {
      if (!e.currentTarget.contains(e.relatedTarget as Node)) setOpen(false)
    }}>
      <Icon name="search" size={22} className="search__icon" />
      <input
        ref={inputRef}
        className="search__input"
        type="search"
        value={value}
        placeholder="Search for games, top-ups and more"
        aria-label="Search products"
        aria-autocomplete="list"
        aria-expanded={showDropdown}
        autoComplete="off"
        onChange={(e) => {
          setValue(e.target.value)
          setOpen(true)
          setHighlight(-1)
        }}
        onFocus={() => setOpen(true)}
        onKeyDown={onKeyDown}
      />
      {value && (
        <button type="button" className="search__clear" aria-label="Clear search" onClick={() => { setValue(''); inputRef.current?.focus() }}>
          <Icon name="close" size={18} />
        </button>
      )}

      {showDropdown && (
        <div className="search__dropdown" role="listbox">
          {data?.didYouMean && debounced.length >= 2 && (
            <button type="button" className="search__dym" onClick={() => { setValue(data.didYouMean!); setHighlight(-1) }}>
              Did you mean <strong>{data.didYouMean}</strong>?
            </button>
          )}
          {items.length === 0 && !isFetching && debounced.length >= 2 && (
            <div className="search__empty">No products found for “{debounced}”.</div>
          )}
          {items.map((item, i) => (
            <Link
              key={item.id}
              to={`/product/${item.slug}`}
              className={'search__item' + (i === highlight ? ' is-active' : '')}
              role="option"
              aria-selected={i === highlight}
              onMouseEnter={() => setHighlight(i)}
              onClick={() => setOpen(false)}
            >
              <img src={assetUrl(item.coverUrl)} alt="" width={38} height={50} loading="lazy" />
              <span className="search__item-text">
                <span className="search__item-title">{item.title}</span>
                <span className="search__item-meta">{item.platform.name} · {item.region.name}</span>
              </span>
              <span className="search__item-price">{item.priceCents !== null ? formatPrice(item.priceCents) : 'Sold out'}</span>
            </Link>
          ))}
          {(data?.total ?? 0) > 0 && debounced.length >= 2 && (
            <button type="button" className="search__all" onClick={() => goToResults(value.trim())}>
              See all {data!.total} results for “{value.trim()}”
            </button>
          )}
        </div>
      )}
    </form>
  )
}
