import { apiClient, USE_MOCKS } from './client'
import { products as mockProducts } from '@/data/products'
import { reviews as mockReviews } from '@/data/testimonials'
import { sleep } from '@/lib/utils'
import type { Paginated, Product, ProductQuery, Review } from '@/types'

const MOCK_LATENCY = 180

function applyQuery(source: Product[], query: ProductQuery): Paginated<Product> {
  const {
    search = '',
    categories = [],
    skinTypes = [],
    minPrice,
    maxPrice,
    sort = 'featured',
    page = 1,
    pageSize = 6,
  } = query

  const term = search.trim().toLowerCase()

  let items = source.filter((product) => {
    if (term) {
      const haystack = `${product.name} ${product.tagline} ${product.collection}`.toLowerCase()
      if (!haystack.includes(term)) return false
    }
    if (categories.length && !categories.includes(product.category)) return false
    if (skinTypes.length && !skinTypes.some((skin) => product.skinTypes.includes(skin))) return false
    if (minPrice !== undefined && product.price < minPrice) return false
    if (maxPrice !== undefined && product.price > maxPrice) return false
    return true
  })

  items = [...items].sort((a, b) => {
    switch (sort) {
      case 'newest':
        return b.createdAt.localeCompare(a.createdAt)
      case 'price-asc':
        return a.price - b.price
      case 'price-desc':
        return b.price - a.price
      case 'rating':
        return b.rating - a.rating
      default:
        return Number(b.isBestSeller) - Number(a.isBestSeller) || b.reviewCount - a.reviewCount
    }
  })

  const total = items.length
  const totalPages = Math.max(Math.ceil(total / pageSize), 1)
  const safePage = Math.min(Math.max(page, 1), totalPages)
  const start = (safePage - 1) * pageSize

  return {
    items: items.slice(start, start + pageSize),
    page: safePage,
    pageSize,
    total,
    totalPages,
  }
}

export async function fetchProducts(query: ProductQuery = {}): Promise<Paginated<Product>> {
  if (USE_MOCKS) {
    await sleep(MOCK_LATENCY)
    return applyQuery(mockProducts, query)
  }
  const { data } = await apiClient.get<Paginated<Product>>('/products', { params: query })
  return data
}

export async function fetchProductBySlug(slug: string): Promise<Product> {
  if (USE_MOCKS) {
    await sleep(MOCK_LATENCY)
    const product = mockProducts.find((entry) => entry.slug === slug)
    if (!product) throw new Error(`Product not found: ${slug}`)
    return product
  }
  const { data } = await apiClient.get<Product>(`/products/${slug}`)
  return data
}

export async function fetchFeaturedProducts(limit = 3): Promise<Product[]> {
  if (USE_MOCKS) {
    await sleep(MOCK_LATENCY)
    return mockProducts.filter((product) => product.isBestSeller).slice(0, limit)
  }
  const { data } = await apiClient.get<Product[]>('/products/featured', { params: { limit } })
  return data
}

export async function fetchRelatedProducts(slug: string, limit = 4): Promise<Product[]> {
  if (USE_MOCKS) {
    await sleep(MOCK_LATENCY)
    const current = mockProducts.find((entry) => entry.slug === slug)
    const pool = mockProducts.filter((entry) => entry.slug !== slug)
    const sameCategory = pool.filter((entry) => entry.category === current?.category)
    return [...sameCategory, ...pool.filter((entry) => entry.category !== current?.category)].slice(
      0,
      limit,
    )
  }
  const { data } = await apiClient.get<Product[]>(`/products/${slug}/related`, { params: { limit } })
  return data
}

export async function fetchProductReviews(productId: string): Promise<Review[]> {
  if (USE_MOCKS) {
    await sleep(MOCK_LATENCY)
    const matching = mockReviews.filter((review) => review.productId === productId)
    return matching.length ? matching : mockReviews.slice(0, 3)
  }
  const { data } = await apiClient.get<Review[]>(`/products/${productId}/reviews`)
  return data
}
