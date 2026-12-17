import { hueForSlug, vesselForSlug } from './productMapper'
import type { ApiCart, ApiCartItem } from './cart'
import type { CartLine } from '@/types'

export function mapCartItemToLine(item: ApiCartItem): CartLine {
  const slug = item.product.slug
  const vessel = vesselForSlug(slug)
  const hue = hueForSlug(slug)

  return {
    key: String(item.id),
    productId: item.product.id,
    variantId: item.variant?.id ?? '',
    slug,
    name: item.product.name,
    variantLabel: item.variant?.label ?? 'Standard',
    price: item.unit_price,
    quantity: item.quantity,
    vessel,
    hue,
    maxQuantity: 99,
  }
}

export function applyCartSnapshot(cart: ApiCart): {
  lines: CartLine[]
  promoCode: string | null
  totals: ApiCart['totals']
  token?: string | null
} {
  const lines = (cart.items ?? []).map(mapCartItemToLine)
  return {
    lines,
    promoCode: cart.coupon_code ?? null,
    totals: cart.totals,
    token: cart.token,
  }
}