import { create } from 'zustand'
import { persist } from 'zustand/middleware'
import * as cartApi from '@/api/cart'
import { applyCartSnapshot } from '@/api/cartMapper'
import type { ApiCartTotals } from '@/api/cart'
import {
  CART_MERGE_LOCK_KEY,
  getStoredCartToken,
  getStoredToken,
  setStoredCartToken,
  USE_MOCKS,
} from '@/api/client'
import { ApiClientError } from '@/api/errors'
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
  serverTotals: ApiCartTotals | null
  cartToken: string | null
  syncing: boolean
  hydrated: boolean
  lastError: string | null
  merging: boolean

  hydrate: () => Promise<void>
  mergeGuestIntoAccount: () => Promise<boolean>
  resetForGuestSession: () => Promise<void>
  addLine: (product: Product, variant: ProductVariant, quantity?: number) => Promise<void>
  removeLine: (key: string) => Promise<void>
  setQuantity: (key: string, quantity: number) => Promise<void>
  clear: () => Promise<void>
  applyPromo: (code: string) => Promise<boolean>
  clearPromo: () => Promise<void>
  applyServerCart: (cart: cartApi.ApiCart) => void
}

function mockAddLine(
  lines: CartLine[],
  product: Product,
  variant: ProductVariant,
  quantity: number,
): CartLine[] {
  const key = `${product.id}:${variant.id}`
  const existing = lines.find((line) => line.key === key)

  if (existing) {
    return lines.map((line) =>
      line.key === key
        ? { ...line, quantity: clamp(line.quantity + quantity, 1, line.maxQuantity) }
        : line,
    )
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
  return [...lines, line]
}

export const useCartStore = create<CartState>()(
  persist(
    (set, get) => ({
      lines: [],
      promoCode: null,
      promoRate: 0,
      serverTotals: null,
      cartToken: null,
      syncing: false,
      hydrated: false,
      lastError: null,
      merging: false,

      applyServerCart: (cart) => {
        const snapshot = applyCartSnapshot(cart)
        if (snapshot.token) {
          setStoredCartToken(snapshot.token)
        } else if (getStoredToken()) {
          setStoredCartToken(null)
        }
        set({
          lines: snapshot.lines,
          promoCode: snapshot.promoCode,
          promoRate: 0,
          serverTotals: snapshot.totals,
          cartToken: snapshot.token ?? (getStoredToken() ? null : get().cartToken),
          lastError: null,
        })
      },

      mergeGuestIntoAccount: async () => {
        if (USE_MOCKS) {
          return true
        }

        const guestToken = getStoredCartToken()
        const authToken = getStoredToken()

        if (!authToken) {
          return false
        }

        if (!guestToken) {
          await get().hydrate()
          return true
        }

        if (get().merging) {
          return false
        }

        try {
          if (sessionStorage.getItem(CART_MERGE_LOCK_KEY) === '1') {
            await get().hydrate()
            return true
          }
        } catch {
          /* sessionStorage indisponible */
        }

        set({ merging: true, lastError: null })
        try {
          const cart = await cartApi.mergeGuestCart()
          get().applyServerCart(cart)
          setStoredCartToken(null)
          set({ cartToken: null })
          try {
            sessionStorage.setItem(CART_MERGE_LOCK_KEY, '1')
          } catch {
            /* ignore */
          }
          return true
        } catch (error) {
          const message = error instanceof Error ? error.message : 'cart-merge-failed'
          set({ lastError: message })
          return false
        } finally {
          set({ merging: false, hydrated: true })
        }
      },

      resetForGuestSession: async () => {
        if (USE_MOCKS) {
          set({ lines: [], promoCode: null, promoRate: 0, serverTotals: null })
          return
        }
        setStoredCartToken(null)
        try {
          sessionStorage.removeItem(CART_MERGE_LOCK_KEY)
        } catch {
          /* ignore */
        }
        set({
          lines: [],
          serverTotals: null,
          cartToken: null,
          hydrated: false,
          lastError: null,
        })
        await get().hydrate()
      },

      hydrate: async () => {
        if (USE_MOCKS) {
          set({ hydrated: true })
          return
        }
        if (get().syncing) return
        set({ syncing: true, lastError: null })
        try {
          const cart = await cartApi.fetchCart()
          get().applyServerCart(cart)
          set({ hydrated: true })
        } catch (error) {
          if (error instanceof ApiClientError && error.code === 'CART_NOT_FOUND') {
            setStoredCartToken(null)
          }
          set({
            lastError: error instanceof Error ? error.message : 'cart-sync-failed',
            lines: [],
            serverTotals: null,
          })
        } finally {
          set({ syncing: false, hydrated: true })
        }
      },

      addLine: async (product, variant, quantity = 1) => {
        if (USE_MOCKS) {
          set({ lines: mockAddLine(get().lines, product, variant, quantity) })
          return
        }
        if (get().syncing) return
        set({ syncing: true, lastError: null })
        try {
          if (!get().hydrated) {
            await get().hydrate()
          }
          const cart = await cartApi.addCartItem({
            product: product.slug,
            variant: variant.id,
            quantity,
          })
          get().applyServerCart(cart)
        } catch (error) {
          set({ lastError: error instanceof Error ? error.message : 'cart-add-failed' })
          throw error
        } finally {
          set({ syncing: false })
        }
      },

      removeLine: async (key) => {
        if (USE_MOCKS) {
          set({ lines: get().lines.filter((line) => line.key !== key) })
          return
        }
        set({ syncing: true, lastError: null })
        try {
          const cart = await cartApi.removeCartItem(key)
          get().applyServerCart(cart)
        } finally {
          set({ syncing: false })
        }
      },

      setQuantity: async (key, quantity) => {
        if (USE_MOCKS) {
          set({
            lines: get()
              .lines.map((line) =>
                line.key === key ? { ...line, quantity: clamp(quantity, 0, line.maxQuantity) } : line,
              )
              .filter((line) => line.quantity > 0),
          })
          return
        }
        set({ syncing: true, lastError: null })
        try {
          const cart = await cartApi.updateCartItem(key, quantity)
          get().applyServerCart(cart)
        } finally {
          set({ syncing: false })
        }
      },

      clear: async () => {
        if (USE_MOCKS) {
          set({ lines: [], promoCode: null, promoRate: 0, serverTotals: null })
          return
        }
        set({ syncing: true })
        try {
          const cart = await cartApi.clearCartRemote()
          get().applyServerCart(cart)
        } finally {
          set({ syncing: false })
        }
      },

      applyPromo: async (code) => {
        const normalised = code.trim().toUpperCase()
        if (USE_MOCKS) {
          const rate = PROMO_CODES[normalised]
          if (!rate) return false
          set({ promoCode: normalised, promoRate: rate })
          return true
        }
        set({ syncing: true })
        try {
          const cart = await cartApi.applyCartCoupon(normalised)
          get().applyServerCart(cart)
          return true
        } catch {
          return false
        } finally {
          set({ syncing: false })
        }
      },

      clearPromo: async () => {
        if (USE_MOCKS) {
          set({ promoCode: null, promoRate: 0 })
          return
        }
        set({ syncing: true })
        try {
          const cart = await cartApi.removeCartCoupon()
          get().applyServerCart(cart)
        } finally {
          set({ syncing: false })
        }
      },
    }),
    {
      name: 'aurous-cart',
      partialize: (state) =>
        USE_MOCKS
          ? {
              lines: state.lines,
              promoCode: state.promoCode,
              promoRate: state.promoRate,
            }
          : {
              cartToken: state.cartToken,
            },
      onRehydrateStorage: () => (state) => {
        if (!USE_MOCKS && state?.cartToken) {
          setStoredCartToken(state.cartToken)
        }
      },
    },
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
  const serverTotals = useCartStore((state) => state.serverTotals)

  if (!USE_MOCKS && serverTotals) {
    const itemCount = lines.reduce((sum, line) => sum + line.quantity, 0)
    const subtotal = serverTotals.subtotal
    return {
      itemCount,
      subtotal,
      discount: serverTotals.discount_total,
      shipping: serverTotals.shipping_total,
      taxes: serverTotals.tax_total,
      total: serverTotals.grand_total,
      freeShippingRemaining: Math.max(FREE_SHIPPING_THRESHOLD - subtotal, 0),
    }
  }

  return computeTotals(lines, promoRate)
}