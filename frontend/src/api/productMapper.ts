import type {
  Product,
  ProductCategory,
  ProductQuery,
  ProductSort,
  ProductVariant,
  Review,
  SkinType,
  VesselKind,
} from '@/types'

const VESSELS: VesselKind[] = ['bottle', 'dropper', 'jar', 'tube', 'soap', 'set', 'candle']

const FRONT_TO_API_CATEGORY: Record<ProductCategory, string> = {
  'pure-argan': 'huile-argan',
  'facial-rituals': 'soins-visage',
  'body-elixirs': 'soins-corps',
  'hair-care': 'cheveux',
  gifting: 'coffrets-cadeaux',
}

const API_TO_FRONT_CATEGORY: Record<string, ProductCategory> = {
  'huile-argan': 'pure-argan',
  'huiles-vegetales': 'pure-argan',
  'huiles-precieuses': 'pure-argan',
  'soins-visage': 'facial-rituals',
  'cremes-visage': 'facial-rituals',
  serums: 'facial-rituals',
  'soins-corps': 'body-elixirs',
  gommages: 'body-elixirs',
  'baumes-beurres': 'body-elixirs',
  'savons-hammam': 'body-elixirs',
  cheveux: 'hair-care',
  'coffrets-cadeaux': 'gifting',
}

const SORT_TO_API: Record<ProductSort, string> = {
  featured: 'featured',
  newest: 'newest',
  'price-asc': 'price_asc',
  'price-desc': 'price_desc',
  rating: 'rating',
}

export interface ApiListProduct {
  id: string
  name: string
  slug: string
  sku?: string
  short_description?: string | null
  price: number
  compare_at_price?: number | null
  rating_avg?: number
  reviews_count?: number
  is_featured?: boolean
  is_new?: boolean
  published_at?: string | null
  categories?: { name: string; slug: string }[]
  default_variant?: ApiVariant | null
}

export interface ApiDetailProduct extends ApiListProduct {
  description?: string | null
  ingredients?: string | null
  benefits?: string | string[] | null
  usage_instructions?: string | null
  variants?: ApiVariant[]
}

export interface ApiVariant {
  id: string
  label?: string
  sku?: string
  size?: string | null
  volume?: string | null
  price: number
  compare_at_price?: number | null
  is_default?: boolean
  available_quantity?: number
  in_stock?: boolean
}

export interface ApiReview {
  id: string
  rating: number
  title?: string | null
  body?: string | null
  author?: string | null
  is_verified_purchase?: boolean
  created_at?: string | null
}

export function vesselForSlug(slug: string): VesselKind {
  let hash = 0
  for (let i = 0; i < slug.length; i += 1) {
    hash = (hash + slug.charCodeAt(i) * (i + 1)) % VESSELS.length
  }
  return VESSELS[hash] ?? 'bottle'
}

export function hueForSlug(slug: string): number {
  let hash = 0
  for (let i = 0; i < slug.length; i += 1) {
    hash = (hash * 31 + slug.charCodeAt(i)) % 360
  }
  return hash
}

function mapCategory(categories?: { slug: string; name?: string }[]): ProductCategory {
  const slug = categories?.[0]?.slug
  if (slug && API_TO_FRONT_CATEGORY[slug]) {
    return API_TO_FRONT_CATEGORY[slug]
  }
  return 'pure-argan'
}

function mapCollection(categories?: { slug: string; name?: string }[]): string {
  return categories?.[0]?.name ?? 'AUROUS'
}

function mapVariant(v: ApiVariant): ProductVariant {
  const stock = v.available_quantity ?? (v.in_stock ? 12 : 0)
  return {
    id: v.id,
    label: v.label ?? v.size ?? v.volume ?? 'Standard',
    size: v.size ?? v.volume ?? '',
    price: v.price,
    compareAtPrice: v.compare_at_price ?? undefined,
    sku: v.sku ?? '',
    stock: Math.max(stock, 0),
  }
}

function parseBenefits(value: string | string[] | null | undefined): string[] {
  if (Array.isArray(value)) return value
  if (!value) return []
  return value
    .split(/\n|•|;/)
    .map((line) => line.trim())
    .filter(Boolean)
}

export function mapListProduct(api: ApiListProduct): Product {
  const category = mapCategory(api.categories)
  const vessel = vesselForSlug(api.slug)
  const hue = hueForSlug(api.slug)
  const defaultVariant = api.default_variant ? mapVariant(api.default_variant) : undefined
  const variants = defaultVariant ? [defaultVariant] : []

  return {
    id: api.id,
    slug: api.slug,
    name: api.name,
    tagline: api.short_description ?? '',
    description: api.short_description ?? '',
    story: '',
    category,
    collection: mapCollection(api.categories),
    price: api.price,
    compareAtPrice: api.compare_at_price ?? undefined,
    rating: api.rating_avg ?? 0,
    reviewCount: api.reviews_count ?? 0,
    badge: api.is_new ? 'Nouveau' : undefined,
    vessel,
    hue,
    gallery: [vessel],
    ingredients: [],
    benefits: [],
    ritual: [],
    variants,
    skinTypes: ['all'] as SkinType[],
    stock: defaultVariant?.stock ?? 0,
    isNew: Boolean(api.is_new),
    isBestSeller: Boolean(api.is_featured),
    createdAt: api.published_at ?? new Date(0).toISOString(),
  }
}

export function mapDetailProduct(api: ApiDetailProduct): Product {
  const base = mapListProduct(api)
  const variants =
    api.variants && api.variants.length > 0
      ? api.variants.map(mapVariant)
      : base.variants.length
        ? base.variants
        : [
            {
              id: `${api.id}-default`,
              label: 'Standard',
              size: '',
              price: api.price,
              sku: api.sku ?? '',
              stock: 12,
            },
          ]

  return {
    ...base,
    description: api.description ?? base.description,
    story: api.usage_instructions ?? '',
    ingredients: api.ingredients ? api.ingredients.split(/,|\n/).map((s) => s.trim()).filter(Boolean) : [],
    benefits: parseBenefits(api.benefits ?? null),
    variants,
    stock: variants.reduce((max, v) => Math.max(max, v.stock), 0),
  }
}

function finitePrice(value: number | undefined): number | undefined {
  if (value === undefined || value === null || !Number.isFinite(value)) {
    return undefined
  }

  return value
}

export function buildProductListParams(query: ProductQuery): Record<string, string | number | boolean | undefined> {
  const category = query.categories?.[0] ? FRONT_TO_API_CATEGORY[query.categories[0]] : undefined
  const sort = query.sort ? SORT_TO_API[query.sort] : 'featured'
  const priceMin = finitePrice(query.minPrice)
  const priceMax = finitePrice(query.maxPrice)

  return {
    q: query.search?.trim() || undefined,
    category,
    ...(priceMin !== undefined ? { price_min: priceMin } : {}),
    ...(priceMax !== undefined ? { price_max: priceMax } : {}),
    sort,
    per_page: query.pageSize ?? 6,
    page: query.page ?? 1,
  }
}

export function mapReview(productSlug: string, productName: string, api: ApiReview): Review {
  const author = api.author ?? 'Client'
  const initials = author
    .split(/\s+/)
    .map((part) => part[0])
    .join('')
    .slice(0, 2)
    .toUpperCase()

  return {
    id: api.id,
    productId: productSlug,
    productName,
    author,
    initials,
    rating: api.rating,
    title: api.title ?? '',
    body: api.body ?? '',
    date: api.created_at ?? new Date().toISOString(),
    verified: Boolean(api.is_verified_purchase),
  }
}