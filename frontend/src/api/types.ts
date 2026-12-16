// Shapes of the JSON returned by the Symfony API.

export interface NamedRef {
  slug: string
  name: string
}

export interface ProductCard {
  id: number
  slug: string
  title: string
  type: string
  coverUrl: string
  platform: NamedRef
  region: NamedRef
  priceCents: number | null
  msrpCents: number
  discountPercent: number
  currency: string
  offerCount: number
  releaseDate: string | null
}

export interface FacetOption {
  slug: string
  name: string
  count: number
  selected: boolean
}

export interface CatalogResponse {
  items: ProductCard[]
  total: number
  page: number
  perPage: number
  pages: number
  query: string
  sort: string
  didYouMean: string | null
  facets: {
    platforms: FacetOption[]
    regions: FacetOption[]
    types: FacetOption[]
    genres: FacetOption[]
    price: { minCents: number | null; maxCents: number | null }
  }
}

export interface SuggestResponse {
  query: string
  items: ProductCard[]
  total: number
  didYouMean: string | null
}

export interface Seller {
  slug: string
  name: string
  rating: number
  reviewsCount: number
  verified: boolean
  avatarColor: string
}

export interface Offer {
  id: number
  priceCents: number
  discountPercent: number
  stock: number
  inStock: boolean
  seller: Seller
}

export interface ProductDetails {
  id: number
  slug: string
  title: string
  type: string
  typeLabel: string
  description: string
  coverUrl: string
  developer: string | null
  publisher: string | null
  releaseDate: string | null
  msrpCents: number
  currency: string
  platform: NamedRef & { activationHint: string }
  region: NamedRef & { description: string }
  genres: NamedRef[]
}

export interface ProductResponse {
  product: ProductDetails
  offers: Offer[]
  bestOfferId: number | null
  editions: ProductCard[]
  similar: ProductCard[]
}

// ---- Homepage ----

export type BlockDisplay = 'hero' | 'product_rail' | 'category_tiles' | 'search_chips'

export interface HomepageLayoutBlock {
  key: string
  display: BlockDisplay
  title: string | null
  viewAllUrl: string | null
}

export interface Banner {
  id: number
  title: string
  subtitle: string
  ctaLabel: string
  ctaUrl: string
  imageUrl: string
}

export interface CategoryTile {
  label: string
  icon: string
  url: string
  count: number
}

export interface SearchChip {
  label: string
  url: string
  searches: number
}

export interface HomepageBlockResponse<T = unknown> extends HomepageLayoutBlock {
  data: T
}

export interface HeroData { main: Banner[]; side: Banner[] }
export interface RailData { products: ProductCard[] }
export interface TilesData { tiles: CategoryTile[] }
export interface ChipsData { chips: SearchChip[] }

// ---- Auth ----

export interface User {
  id: number
  email: string
  displayName: string
  memberSince: string
  roles: string[]
  isAdmin: boolean
  /** The user's own shop, if they sell keys. */
  seller: { slug: string; name: string; verified: boolean } | null
}

export interface AccountStats {
  orders: number
  keysOwned: number
  spentCents: number
  refundedCents: number
}

export interface AuthResponse {
  token: string
  user: User
}

// ---- Cart & orders ----

export interface CartLine {
  offerId: number
  quantity: number
}

export interface QuoteItem {
  offerId: number
  available: boolean
  problem: 'not_found' | 'out_of_stock' | 'quantity_reduced' | null
  requestedQuantity: number
  quantity: number
  maxQuantity?: number
  unitPriceCents?: number
  lineTotalCents?: number
  product?: { slug: string; title: string; coverUrl: string; platform: string; region: string; msrpCents: number }
  seller?: { name: string; rating: number }
}

export interface CartQuote {
  items: QuoteItem[]
  totalCents: number
  currency: string
}

export interface DigitalKey {
  id: number
  revealed: boolean
  code: string | null
  masked: string
  /** Not revealed yet and bought less than 30 days ago. */
  refundable: boolean
}

export interface RefundLine {
  maskedCode: string
  amountCents: number
  createdAt: string
}

export interface OrderItem {
  productSlug: string
  productTitle: string
  coverUrl: string
  platform: string
  activationHint: string
  region: string
  sellerName: string
  unitPriceCents: number
  quantity: number
  lineTotalCents: number
  keys: DigitalKey[]
  refunds: RefundLine[]
}

export type OrderStatus = 'pending' | 'paid' | 'refunded' | 'expired' | 'cancelled'

interface OrderBase {
  reference: string
  status: OrderStatus
  totalCents: number
  refundedCents: number
  currency: string
  createdAt: string
  expiresAt: string | null
  secondsLeft: number
  paidAt: string | null
  payment: { brand: string; last4: string; reference: string } | null
  lastPaymentError: string | null
}

export interface Order extends OrderBase {
  items: OrderItem[]
}

export interface OrderSummary extends OrderBase {
  itemCount: number
  titles: string[]
  coverUrl: string | null
}

export interface CardForm {
  cardNumber: string
  expMonth: number
  expYear: number
  cvc: string
  holder: string
}

export interface NavLink {
  label: string
  url: string
}

export interface CategoryItem extends NavLink {
  icon: string
  count: number
}

export interface CategoryGroup {
  title: string
  items: CategoryItem[]
}

export interface NavigationResponse {
  links: NavLink[]
  categories: CategoryGroup[]
}

// ---- Live updates ----

export interface LivePurchase {
  id: number
  productTitle: string
  productSlug: string
  coverUrl: string
  platform: string
  paidAt: string
}

// ---- Seller dashboard ----

export interface SellerShop {
  slug: string
  name: string
  rating: number
  reviewsCount: number
  verified: boolean
  avatarColor: string
  joinedAt: string
}

export interface SellerOffer {
  id: number
  priceCents: number
  stock: number
  active: boolean
  sold: number
  revenueCents: number
  /** Cheapest price of other sellers for the same product (null = no competition). */
  lowestOtherCents: number | null
  product: { id: number; slug: string; title: string; coverUrl: string; msrpCents: number; platform: string; region: string }
}

export interface SellerSale {
  keyId: number
  productTitle: string
  productSlug: string
  priceCents: number
  orderReference: string
  soldAt: string
}

export interface SellerDashboard {
  seller: SellerShop
  stats: { keysAvailable: number; activeOffers: number; keysSold: number; revenueCents: number }
  offers: SellerOffer[]
  sales: SellerSale[]
}

export interface KeyUploadResult {
  added: number
  skipped?: number
  invalid: string[]
  duplicatesInUpload?: number
  offerId?: number
}

// ---- Admin panel ----

export interface AdminMeta {
  platforms: NamedRef[]
  regions: NamedRef[]
  genres: NamedRef[]
  types: NamedRef[]
  providers: { name: string; display: BlockDisplay }[]
}

export interface AdminProductRow {
  id: number
  slug: string
  title: string
  type: string
  active: boolean
  msrpCents: number
  coverUrl: string
  platform: string
  region: string
  offers: number
  stock: number
  minPriceCents: number | null
}

/** The product form. platform / region / genres are slugs. */
export interface AdminProduct {
  id?: number
  slug?: string
  title: string
  gameGroup: string
  type: string
  description: string
  platform: string
  region: string
  genres: string[]
  msrpCents: number
  developer: string | null
  publisher: string | null
  releaseDate: string | null
  popularity: number
  searchAliases: string | null
  coverUrl?: string
  active?: boolean
}

export interface AdminBanner {
  id?: number
  placement: 'main' | 'side'
  title: string
  subtitle: string
  ctaLabel: string
  ctaUrl: string
  imageUrl: string
  previewUrl?: string
  position: number
  active: boolean
  startsAt: string | null
  endsAt: string | null
}

export interface AdminBlock {
  id: number
  blockKey: string
  provider: string
  display: BlockDisplay
  title: string | null
  viewAllUrl: string | null
  position: number
  enabled: boolean
  settings: Record<string, unknown>
}

export interface AdminOverview {
  stats: {
    revenue_cents: number
    revenue_today_cents: number
    paid_orders: number
    pending_orders: number
    keys_sold: number
    keys_in_stock: number
    refunded_cents: number
    users: number
    sellers: number
    active_products: number
  }
  recentOrders: { reference: string; status: OrderStatus; totalCents: number; refundedCents: number; createdAt: string; buyer: string; lines: number }[]
}

export interface AdminSeller {
  id: number
  slug: string
  name: string
  rating: number
  reviewsCount: number
  verified: boolean
  avatarColor: string
  joinedAt: string
  owner: string | null
  offers: number
  stock: number
  sold: number
}
