import { USE_MOCKS } from './client'
import { apiDelete, apiGet, apiPost } from './http'
import { mapListProduct, type ApiListProduct } from './productMapper'
import { sleep } from '@/lib/utils'
import type { Product, WishlistEntry } from '@/types'

interface ApiWishlistItem {
  id: number
  product: ApiListProduct | null
  added_at?: string
}

interface ApiWishlist {
  items?: ApiWishlistItem[]
}

function mapWishlistItem(item: ApiWishlistItem): WishlistEntry | null {
  if (!item.product) return null
  const product = mapListProduct(item.product)
  return {
    productId: product.id,
    slug: product.slug,
    name: product.name,
    price: product.price,
    vessel: product.vessel,
    hue: product.hue,
    addedAt: item.added_at ?? new Date().toISOString(),
  }
}

export async function fetchWishlist(): Promise<WishlistEntry[]> {
  if (USE_MOCKS) {
    await sleep(120)
    return []
  }
  const data = await apiGet<ApiWishlist>('/wishlist')
  return (data.items ?? []).map(mapWishlistItem).filter((entry): entry is WishlistEntry => entry !== null)
}

export async function addWishlistItem(product: Product): Promise<WishlistEntry[]> {
  if (USE_MOCKS) {
    await sleep(120)
    return [
      {
        productId: product.id,
        slug: product.slug,
        name: product.name,
        price: product.price,
        vessel: product.vessel,
        hue: product.hue,
        addedAt: new Date().toISOString(),
      },
    ]
  }
  const data = await apiPost<ApiWishlist>('/wishlist/items', { product: product.slug })
  return (data.items ?? []).map(mapWishlistItem).filter((entry): entry is WishlistEntry => entry !== null)
}

export async function removeWishlistItem(productIdOrSlug: string): Promise<WishlistEntry[]> {
  if (USE_MOCKS) {
    await sleep(120)
    return []
  }
  const data = await apiDelete<ApiWishlist>(`/wishlist/items/${productIdOrSlug}`)
  return (data.items ?? []).map(mapWishlistItem).filter((entry): entry is WishlistEntry => entry !== null)
}