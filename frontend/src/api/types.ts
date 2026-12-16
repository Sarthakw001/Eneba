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
}

export type OrderStatus = 'pending' | 'paid' | 'expired' | 'cancelled'

interface OrderBase {
  reference: string
  status: OrderStatus
  totalCents: number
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
