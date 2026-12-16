import { apiFetch } from './client'
import type {
  AuthResponse, CardForm, CartLine, CartQuote, CatalogResponse, HomepageBlockResponse, HomepageLayoutBlock,
  NavigationResponse, Order, OrderSummary, ProductResponse, SuggestResponse, User, DigitalKey,
} from './types'

export const api = {
  navigation: () => apiFetch<NavigationResponse>('/api/navigation'),

  homepageLayout: () => apiFetch<{ blocks: HomepageLayoutBlock[] }>('/api/homepage'),
  homepageBlock: <T>(key: string) => apiFetch<HomepageBlockResponse<T>>(`/api/homepage/blocks/${encodeURIComponent(key)}`),

  /** params is the store URL query string, passed through as-is. */
  products: (params: URLSearchParams, signal?: AbortSignal) => apiFetch<CatalogResponse>(`/api/products?${params.toString()}`, { signal }),
  product: (slug: string) => apiFetch<ProductResponse>(`/api/products/${encodeURIComponent(slug)}`),
  suggest: (q: string, signal?: AbortSignal) => apiFetch<SuggestResponse>(`/api/search/suggest?q=${encodeURIComponent(q)}`, { signal }),

  register: (body: { email: string; password: string; displayName: string }) => apiFetch<AuthResponse>('/api/auth/register', { method: 'POST', body }),
  login: (body: { email: string; password: string }) => apiFetch<AuthResponse>('/api/auth/login', { method: 'POST', body }),
  logout: () => apiFetch<{ ok: boolean }>('/api/auth/logout', { method: 'POST' }),
  me: () => apiFetch<{ user: User }>('/api/auth/me'),

  quote: (items: CartLine[]) => apiFetch<CartQuote>('/api/cart/quote', { method: 'POST', body: { items } }),

  createOrder: (items: CartLine[]) => apiFetch<{ order: Order }>('/api/orders', { method: 'POST', body: { items } }),
  payOrder: (reference: string, card: CardForm) => apiFetch<{ order: Order }>(`/api/orders/${reference}/pay`, { method: 'POST', body: card }),
  cancelOrder: (reference: string) => apiFetch<{ order: Order }>(`/api/orders/${reference}/cancel`, { method: 'POST' }),
  orders: () => apiFetch<{ orders: OrderSummary[] }>('/api/orders'),
  order: (reference: string) => apiFetch<{ order: Order }>(`/api/orders/${reference}`),
  revealKey: (reference: string, keyId: number) => apiFetch<{ key: DigitalKey }>(`/api/orders/${reference}/keys/${keyId}/reveal`, { method: 'POST' }),
}
