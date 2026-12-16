import { useEffect, useRef } from 'react'
import { useQueryClient } from '@tanstack/react-query'
import { useLocation } from 'react-router-dom'
import { api } from '../api/endpoints'
import { useToast } from '../state/toast'

const EVERY_MS = 20_000

/**
 * "Someone just bought …" pop-ups, like on big marketplaces.
 * Asks the API for new purchases every 20 seconds while the tab is visible,
 * and refreshes the stock of those products in the background.
 */
export function LivePurchases() {
  const toast = useToast()
  const queryClient = useQueryClient()
  const { pathname } = useLocation()
  const cursor = useRef<number | null>(null)
  // Read the current page inside the timer without restarting it on every navigation.
  const pathRef = useRef(pathname)
  useEffect(() => {
    pathRef.current = pathname
  }, [pathname])

  useEffect(() => {
    let stopped = false

    const poll = async () => {
      if (document.visibilityState !== 'visible') return
      try {
        const feed = await api.livePurchases(cursor.current)
        if (stopped) return
        const first = cursor.current === null
        cursor.current = feed.cursor
        if (first || feed.items.length === 0) return

        const slugs = new Set(feed.items.map((i) => i.productSlug))
        slugs.forEach((slug) => queryClient.invalidateQueries({ queryKey: ['product', slug] }))

        // No pop-ups while paying, in the panels, or right after the buyer's own purchase.
        if (/^\/(checkout|orders|admin|sell)/.test(pathRef.current)) return
        const latest = feed.items[feed.items.length - 1]
        const more = feed.items.length > 1 ? ` (+${feed.items.length - 1} more)` : ''
        toast(`Someone just bought ${latest.productTitle}${more}`, { to: `/product/${latest.productSlug}`, label: 'View' })
      } catch {
        // offline for a moment: try again next time
      }
    }

    poll()
    const timer = window.setInterval(poll, EVERY_MS)
    return () => {
      stopped = true
      window.clearInterval(timer)
    }
  }, [toast, queryClient])

  return null
}
