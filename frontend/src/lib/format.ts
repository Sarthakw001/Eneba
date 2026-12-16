const money = new Intl.NumberFormat('en-IE', { style: 'currency', currency: 'EUR' })

/** 1740 -> "€17.40" */
export function formatPrice(cents: number | null | undefined, currency = 'EUR'): string {
  if (cents === null || cents === undefined) return '—'
  if (currency !== 'EUR') {
    return new Intl.NumberFormat('en-IE', { style: 'currency', currency }).format(cents / 100)
  }
  return money.format(cents / 100)
}

export function formatDate(iso: string | null): string {
  if (!iso) return ''
  return new Date(iso).toLocaleDateString('en-GB', { day: 'numeric', month: 'short', year: 'numeric' })
}

export function formatDateTime(iso: string | null): string {
  if (!iso) return ''
  return new Date(iso).toLocaleString('en-GB', { day: 'numeric', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' })
}

/** Seller rating words, like on Eneba: 9.78 -> "Superb" */
export function ratingLabel(rating: number): string {
  if (rating <= 0) return 'New seller'
  if (rating >= 9.75) return 'Superb'
  if (rating >= 9.5) return 'Excellent'
  if (rating >= 9) return 'Very good'
  return 'Good'
}

export function initials(name: string): string {
  return name.split(/\s+/).map((w) => w[0]).join('').slice(0, 2).toUpperCase()
}

/** "12.50" or "12,50" typed by a person -> 1250 cents. null when it is not a price. */
export function parsePriceInput(value: string): number | null {
  const clean = value.trim().replace('€', '').replace(',', '.')
  if (!/^\d+(\.\d{1,2})?$/.test(clean)) return null
  return Math.round(parseFloat(clean) * 100)
}

/** 1250 -> "12.50" for a price input. */
export function centsToInput(cents: number): string {
  return (cents / 100).toFixed(2)
}

/** "2 min ago", "just now" */
export function timeAgo(iso: string): string {
  const seconds = Math.max(0, Math.round((Date.now() - new Date(iso).getTime()) / 1000))
  if (seconds < 45) return 'just now'
  const minutes = Math.round(seconds / 60)
  if (minutes < 60) return `${minutes} min ago`
  const hours = Math.round(minutes / 60)
  if (hours < 24) return `${hours} h ago`
  return formatDate(iso)
}

/** 9.8 -> "9.80"; a shop without reviews yet -> "New seller" */
export function ratingText(rating: number): string {
  return rating > 0 ? rating.toFixed(2) : 'New seller'
}
