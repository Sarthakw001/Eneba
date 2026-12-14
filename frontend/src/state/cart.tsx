import { createContext, useCallback, useContext, useEffect, useMemo, useState, type ReactNode } from 'react'
import type { CartLine } from '../api/types'

/**
 * The cart is stored in the browser (localStorage), so guests can use it.
 * It only keeps offer ids and quantities. Prices always come from the API (/api/cart/quote).
 */
const STORAGE_KEY = 'kv_cart'
export const MAX_QUANTITY = 10

interface CartState {
  lines: CartLine[]
  count: number
  add: (offerId: number, quantity?: number) => void
  setQuantity: (offerId: number, quantity: number) => void
  remove: (offerId: number) => void
  removeMany: (offerIds: number[]) => void
  clear: () => void
}

const CartContext = createContext<CartState | null>(null)

function load(): CartLine[] {
  try {
    const raw = JSON.parse(localStorage.getItem(STORAGE_KEY) ?? '[]')
    return Array.isArray(raw)
      ? raw.filter((l) => Number.isInteger(l?.offerId) && Number.isInteger(l?.quantity) && l.quantity > 0)
      : []
  } catch {
    return []
  }
}

export function CartProvider({ children }: { children: ReactNode }) {
  const [lines, setLines] = useState<CartLine[]>(load)

  useEffect(() => {
    try {
      localStorage.setItem(STORAGE_KEY, JSON.stringify(lines))
    } catch {
      // ignore
    }
  }, [lines])

  // Keep several open tabs in sync.
  useEffect(() => {
    const onStorage = (e: StorageEvent) => {
      if (e.key === STORAGE_KEY) setLines(load())
    }
    window.addEventListener('storage', onStorage)
    return () => window.removeEventListener('storage', onStorage)
  }, [])

  const add = useCallback((offerId: number, quantity = 1) => {
    setLines((current) => {
      const existing = current.find((l) => l.offerId === offerId)
      if (existing) {
        return current.map((l) => (l.offerId === offerId ? { ...l, quantity: Math.min(MAX_QUANTITY, l.quantity + quantity) } : l))
      }
      return [...current, { offerId, quantity: Math.min(MAX_QUANTITY, quantity) }]
    })
  }, [])

  const setQuantity = useCallback((offerId: number, quantity: number) => {
    setLines((current) =>
      quantity <= 0
        ? current.filter((l) => l.offerId !== offerId)
        : current.map((l) => (l.offerId === offerId ? { ...l, quantity: Math.min(MAX_QUANTITY, quantity) } : l)),
    )
  }, [])

  const remove = useCallback((offerId: number) => setLines((c) => c.filter((l) => l.offerId !== offerId)), [])
  const removeMany = useCallback((ids: number[]) => setLines((c) => c.filter((l) => !ids.includes(l.offerId))), [])
  const clear = useCallback(() => setLines([]), [])

  const value = useMemo(
    () => ({ lines, count: lines.reduce((sum, l) => sum + l.quantity, 0), add, setQuantity, remove, removeMany, clear }),
    [lines, add, setQuantity, remove, removeMany, clear],
  )

  return <CartContext.Provider value={value}>{children}</CartContext.Provider>
}

export function useCart(): CartState {
  const ctx = useContext(CartContext)
  if (!ctx) throw new Error('useCart must be used inside CartProvider')
  return ctx
}
