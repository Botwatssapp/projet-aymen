export type Locale = 'fr' | 'en' | 'ar'
export type CurrencyCode = 'MAD' | 'EUR' | 'USD'

export type ProductCategory =
  | 'pure-argan'
  | 'facial-rituals'
  | 'body-elixirs'
  | 'hair-care'
  | 'gifting'

export type SkinType = 'all' | 'dry' | 'oily' | 'sensitive' | 'mature'

/** Identifier consumed by <ProductImage /> to render the illustrated vessel. */
export type VesselKind = 'bottle' | 'dropper' | 'jar' | 'tube' | 'soap' | 'set' | 'candle'

export interface ProductVariant {
  id: string
  label: string
  size: string
  price: number
  compareAtPrice?: number
  sku: string
  stock: number
}

export interface Product {
  id: string
  slug: string
  name: string
  tagline: string
  description: string
  story: string
  category: ProductCategory
  collection: string
  price: number
  compareAtPrice?: number
  rating: number
  reviewCount: number
  badge?: string
  vessel: VesselKind
  hue: number
  gallery: VesselKind[]
  ingredients: string[]
  benefits: string[]
  ritual: { step: string; detail: string }[]
  variants: ProductVariant[]
  skinTypes: SkinType[]
  stock: number
  isNew: boolean
  isBestSeller: boolean
  createdAt: string
}

export interface CartLine {
  key: string
  productId: string
  variantId: string
  slug: string
  name: string
  variantLabel: string
  price: number
  quantity: number
  vessel: VesselKind
  hue: number
  maxQuantity: number
}

export interface WishlistEntry {
  productId: string
  slug: string
  name: string
  price: number
  vessel: VesselKind
  hue: number
  addedAt: string
}

export interface Address {
  id: string
  label: string
  firstName: string
  lastName: string
  fullName: string
  line1: string
  line2?: string
  city: string
  region?: string
  postalCode: string
  country: string
  countryCode: string
  phone: string
  isDefault: boolean
  company?: string
}

export interface User {
  id: string
  firstName: string
  lastName: string
  email: string
  phone?: string
  loyaltyPoints: number
  tier: string
  createdAt: string
  role: 'customer' | 'admin' | 'manager'
}

export type OrderStatus =
  | 'pending'
  | 'payment_pending'
  | 'paid'
  | 'processing'
  | 'shipped'
  | 'delivered'
  | 'cancelled'
  | 'refunded'
  | 'payment_failed'

export type PaymentStatusKey = 'unpaid' | 'pending' | 'paid' | 'failed' | 'refunded'

export interface OrderLine {
  id?: string
  productId: string
  productSlug?: string
  name: string
  variantLabel: string
  quantity: number
  /** Prix unitaire snapshot (alias `unitPrice`). */
  price: number
  unitPrice: number
  lineTotal: number
  vessel: VesselKind
  hue: number
  sku?: string
}

export interface OrderEvent {
  status: OrderStatus | 'confirmed'
  label: string
  date: string
  done: boolean
}

export interface Order {
  id: string
  reference: string
  date: string
  status: OrderStatus
  statusLabel?: string
  paymentStatus?: PaymentStatusKey
  paymentStatusLabel?: string
  isCancellable?: boolean
  lines: OrderLine[]
  subtotal: number
  discount?: number
  shipping: number
  taxes: number
  total: number
  currency?: string
  couponCode?: string | null
  customerNote?: string | null
  address: Address
  paymentMethod: string
  timeline: OrderEvent[]
  trackingNumber?: string
  carrier?: string
}

export interface Review {
  id: string
  productId: string
  productName: string
  author: string
  initials: string
  rating: number
  title: string
  body: string
  date: string
  verified: boolean
}

export interface BlogPost {
  slug: string
  title: string
  excerpt: string
  category: string
  readingTime: number
  date: string
  author: string
  authorRole: string
  hue: number
  content: { heading?: string; paragraphs: string[] }[]
  tags: string[]
  featured: boolean
}

export interface Testimonial {
  id: string
  quote: string
  author: string
  location: string
  initials: string
  rating: number
}

export interface FaqEntry {
  question: string
  answer: string
  group: string
}

export interface Paginated<T> {
  items: T[]
  page: number
  pageSize: number
  total: number
  totalPages: number
}

export interface ProductQuery {
  search?: string
  categories?: ProductCategory[]
  skinTypes?: SkinType[]
  minPrice?: number
  maxPrice?: number
  sort?: ProductSort
  page?: number
  pageSize?: number
}

export type ProductSort = 'featured' | 'newest' | 'price-asc' | 'price-desc' | 'rating'
