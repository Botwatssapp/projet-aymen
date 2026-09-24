import { create } from 'zustand'
import { persist } from 'zustand/middleware'
import type { Product, WishlistEntry } from '@/types'

interface WishlistState {
  entries: WishlistEntry[]
  toggle: (product: Product) => boolean
  remove: (productId: string) => void
  clear: () => void
  has: (productId: string) => boolean
}

export const useWishlistStore = create<WishlistState>()(
  persist(
    (set, get) => ({
      entries: [],

      has: (productId) => get().entries.some((entry) => entry.productId === productId),

      toggle: (product) => {
        const exists = get().entries.some((entry) => entry.productId === product.id)
        if (exists) {
          set({ entries: get().entries.filter((entry) => entry.productId !== product.id) })
          return false
        }
        const entry: WishlistEntry = {
          productId: product.id,
          slug: product.slug,
          name: product.name,
          price: product.price,
          vessel: product.vessel,
          hue: product.hue,
          addedAt: new Date().toISOString(),
        }
        set({ entries: [entry, ...get().entries] })
        return true
      },

      remove: (productId) =>
        set({ entries: get().entries.filter((entry) => entry.productId !== productId) }),

      clear: () => set({ entries: [] }),
    }),
    { name: 'aurous-wishlist' },
  ),
)
