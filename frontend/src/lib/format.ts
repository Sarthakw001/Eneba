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
  if (rating >= 9.75) return 'Superb'
  if (rating >= 9.5) return 'Excellent'
  if (rating >= 9) return 'Very good'
  return 'Good'
}

export function initials(name: string): string {
  return name.split(/\s+/).map((w) => w[0]).join('').slice(0, 2).toUpperCase()
}
