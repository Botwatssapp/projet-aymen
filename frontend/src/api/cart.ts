import { apiDelete, apiGet, apiPatch, apiPost } from './http'

export interface ApiCartTotals {
  subtotal: number
  discount_total: number
  tax_total: number
  shipping_total: number
  grand_total: number
}

export interface ApiCartItem {
  id: number
  product: { id: string; name: string; slug: string }
  variant: { id: string; label: string; sku?: string } | null
  unit_price: number
  quantity: number
  line_total: number
}

export interface ApiCart {
  id: string
  token?: string | null
  coupon_code?: string | null
  items: ApiCartItem[]
  totals: ApiCartTotals
}

export async function fetchCart(): Promise<ApiCart> {
  return apiGet<ApiCart>('/cart')
}

/** Fusion idempotente panier invité → compte (nécessite Bearer + X-Cart-Token). */
export async function mergeGuestCart(): Promise<ApiCart> {
  return apiPost<ApiCart>('/cart/merge')
}

export async function addCartItem(payload: {
  product: string
  variant?: string | null
  quantity?: number
}): Promise<ApiCart> {
  return apiPost<ApiCart>('/cart/items', payload)
}

export async function updateCartItem(itemId: string | number, quantity: number): Promise<ApiCart> {
  return apiPatch<ApiCart>(`/cart/items/${itemId}`, { quantity })
}

export async function removeCartItem(itemId: string | number): Promise<ApiCart> {
  return apiDelete<ApiCart>(`/cart/items/${itemId}`)
}

export async function clearCartRemote(): Promise<ApiCart> {
  return apiDelete<ApiCart>('/cart')
}

export async function applyCartCoupon(code: string): Promise<ApiCart> {
  return apiPost<ApiCart>('/cart/coupon', { code })
}

export async function removeCartCoupon(): Promise<ApiCart> {
  return apiDelete<ApiCart>('/cart/coupon')
}