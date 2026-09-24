import { create } from 'zustand'
import { persist } from 'zustand/middleware'
import { clamp } from '@/lib/utils'
import type { CartLine, Product, ProductVariant } from '@/types'

export const FREE_SHIPPING_THRESHOLD = 800
export const STANDARD_SHIPPING = 49
export const TAX_RATE = 0.08

const PROMO_CODES: Record<string, number> = {
  GIFTGOLD: 0.1,
  CODEOR: 0.1,
  ESSAOUIRA: 0.15,
}

interface CartState {
  lines: CartLine[]
  promoCode: string | null
  promoRate: number
  addLine: (product: Product, variant: ProductVariant, quantity?: number) => void
  removeLine: (key: string) => void
  setQuantity: (key: string, quantity: number) => void
  clear: () => void
  applyPromo: (code: string) => boolean
  clearPromo: () => void
}

export const useCartStore = create<CartState>()(
  persist(
    (set, get) => ({
      lines: [],
      promoCode: null,
      promoRate: 0,

      addLine: (product, variant, quantity = 1) => {
        const key = `${product.id}:${variant.id}`
        const existing = get().lines.find((line) => line.key === key)

        if (existing) {
          set({
            lines: get().lines.map((line) =>
              line.key === key
                ? { ...line, quantity: clamp(line.quantity + quantity, 1, line.maxQuantity) }
                : line,
            ),
          })
          return
        }

        const line: CartLine = {
          key,
          productId: product.id,
          variantId: variant.id,
          slug: product.slug,
          name: product.name,
          variantLabel: variant.label,
          price: variant.price,
          quantity: clamp(quantity, 1, Math.max(variant.stock, 1)),
          vessel: product.vessel,
          hue: product.hue,
          maxQuantity: Math.max(variant.stock, 1),
        }
        set({ lines: [...get().lines, line] })
      },

      removeLine: (key) => set({ lines: get().lines.filter((line) => line.key !== key) }),

      setQuantity: (key, quantity) =>
        set({
          lines: get()
            .lines.map((line) =>
              line.key === key
                ? { ...line, quantity: clamp(quantity, 0, line.maxQuantity) }
                : line,
            )
            .filter((line) => line.quantity > 0),
        }),

      clear: () => set({ lines: [], promoCode: null, promoRate: 0 }),

      applyPromo: (code) => {
        const normalised = code.trim().toUpperCase()
        const rate = PROMO_CODES[normalised]
        if (!rate) return false
        set({ promoCode: normalised, promoRate: rate })
        return true
      },

      clearPromo: () => set({ promoCode: null, promoRate: 0 }),
    }),
    { name: 'aurous-cart' },
  ),
)

export interface CartTotals {
  itemCount: number
  subtotal: number
  discount: number
  shipping: number
  taxes: number
  total: number
  freeShippingRemaining: number
}

export function computeTotals(lines: CartLine[], promoRate = 0): CartTotals {
  const subtotal = lines.reduce((sum, line) => sum + line.price * line.quantity, 0)
  const itemCount = lines.reduce((sum, line) => sum + line.quantity, 0)
  const discount = Math.round(subtotal * promoRate)
  const netSubtotal = subtotal - discount
  const shipping = netSubtotal === 0 || netSubtotal >= FREE_SHIPPING_THRESHOLD ? 0 : STANDARD_SHIPPING
  const taxes = Math.round(netSubtotal * TAX_RATE)

  return {
    itemCount,
    subtotal,
    discount,
    shipping,
    taxes,
    total: netSubtotal + shipping + taxes,
    freeShippingRemaining: Math.max(FREE_SHIPPING_THRESHOLD - netSubtotal, 0),
  }
}

export function useCartTotals(): CartTotals {
  const lines = useCartStore((state) => state.lines)
  const promoRate = useCartStore((state) => state.promoRate)
  return computeTotals(lines, promoRate)
}
