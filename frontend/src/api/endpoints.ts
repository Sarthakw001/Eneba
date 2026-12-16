import { apiFetch } from './client'
import type {
  AccountStats, AdminBanner, AdminBlock, AdminMeta, AdminOverview, AdminProduct, AdminProductRow, AdminSeller,
  AuthResponse, CardForm, CartLine, CartQuote, CatalogResponse, DigitalKey, HomepageBlockResponse, HomepageLayoutBlock,
  KeyUploadResult, LivePurchase, NavigationResponse, Order, OrderSummary, ProductResponse, SellerDashboard, SellerShop,
  SuggestResponse, User,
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
  refundKey: (reference: string, keyId: number) => apiFetch<{ order: Order }>(`/api/orders/${reference}/keys/${keyId}/refund`, { method: 'POST' }),

  livePurchases: (after: number | null) => apiFetch<{ cursor: number; items: LivePurchase[] }>(`/api/live/purchases${after !== null ? `?after=${after}` : ''}`),

  account: () => apiFetch<{ user: User; stats: AccountStats }>('/api/account'),
  updateAccount: (body: { displayName: string }) => apiFetch<{ user: User }>('/api/account', { method: 'PATCH', body }),
  changePassword: (body: { currentPassword: string; newPassword: string }) => apiFetch<{ ok: boolean }>('/api/account/password', { method: 'POST', body }),

  seller: {
    openShop: (body: { name: string }) => apiFetch<{ seller: SellerShop; user: User }>('/api/seller/shop', { method: 'POST', body }),
    dashboard: () => apiFetch<SellerDashboard>('/api/seller/dashboard'),
    createOffer: (body: { productId: number; priceCents: number; keys: string }) => apiFetch<KeyUploadResult>('/api/seller/offers', { method: 'POST', body }),
    addKeys: (offerId: number, keys: string) => apiFetch<KeyUploadResult>(`/api/seller/offers/${offerId}/keys`, { method: 'POST', body: { keys } }),
    updateOffer: (offerId: number, body: { priceCents?: number; active?: boolean }) => apiFetch<{ id: number }>(`/api/seller/offers/${offerId}`, { method: 'PATCH', body }),
  },

  admin: {
    meta: () => apiFetch<AdminMeta>('/api/admin/meta'),
    overview: () => apiFetch<AdminOverview>('/api/admin/overview'),
    products: (q: string, status: string, page: number) => apiFetch<{ items: AdminProductRow[]; total: number; page: number; pages: number }>(
      `/api/admin/products?q=${encodeURIComponent(q)}&status=${status}&page=${page}`,
    ),
    product: (id: number) => apiFetch<{ product: AdminProduct }>(`/api/admin/products/${id}`),
    createProduct: (body: AdminProduct) => apiFetch<{ product: AdminProduct }>('/api/admin/products', { method: 'POST', body }),
    updateProduct: (id: number, body: AdminProduct) => apiFetch<{ product: AdminProduct }>(`/api/admin/products/${id}`, { method: 'PUT', body }),
    setProductActive: (id: number, active: boolean) => apiFetch<{ product: AdminProduct }>(`/api/admin/products/${id}`, { method: 'PATCH', body: { active } }),

    banners: () => apiFetch<{ banners: AdminBanner[] }>('/api/admin/banners'),
    saveBanner: (b: AdminBanner) => b.id
      ? apiFetch<{ banner: AdminBanner }>(`/api/admin/banners/${b.id}`, { method: 'PUT', body: b })
      : apiFetch<{ banner: AdminBanner }>('/api/admin/banners', { method: 'POST', body: b }),
    deleteBanner: (id: number) => apiFetch<{ ok: boolean }>(`/api/admin/banners/${id}`, { method: 'DELETE' }),

    blocks: () => apiFetch<{ blocks: AdminBlock[] }>('/api/admin/homepage-blocks'),
    createBlock: (body: Partial<AdminBlock>) => apiFetch<{ block: AdminBlock }>('/api/admin/homepage-blocks', { method: 'POST', body }),
    updateBlock: (id: number, body: Partial<AdminBlock>) => apiFetch<{ block: AdminBlock }>(`/api/admin/homepage-blocks/${id}`, { method: 'PUT', body }),
    deleteBlock: (id: number) => apiFetch<{ ok: boolean }>(`/api/admin/homepage-blocks/${id}`, { method: 'DELETE' }),

    sellers: () => apiFetch<{ sellers: AdminSeller[] }>('/api/admin/sellers'),
    verifySeller: (id: number, verified: boolean) => apiFetch<{ seller: SellerShop }>(`/api/admin/sellers/${id}`, { method: 'PATCH', body: { verified } }),
  },
}
