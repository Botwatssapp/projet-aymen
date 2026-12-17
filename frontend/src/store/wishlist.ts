import { create } from 'zustand'
import { persist } from 'zustand/middleware'
import * as wishlistApi from '@/api/wishlist'
import { USE_MOCKS } from '@/api/client'
import { ApiClientError } from '@/api/errors'
import type { Product, WishlistEntry } from '@/types'

interface WishlistState {
  entries: WishlistEntry[]
  syncing: boolean
  hydrated: boolean

  hydrate: () => Promise<void>
  toggle: (product: Product) => Promise<boolean>
  remove: (productId: string) => Promise<void>
  clear: () => void
  has: (productId: string) => boolean
  setFromServer: (entries: WishlistEntry[]) => void
}

export const useWishlistStore = create<WishlistState>()(
  persist(
    (set, get) => ({
      entries: [],
      syncing: false,
      hydrated: false,

      setFromServer: (entries) => set({ entries, hydrated: true }),

      hydrate: async () => {
        if (USE_MOCKS) {
          set({ hydrated: true })
          return
        }
        set({ syncing: true })
        try {
          const entries = await wishlistApi.fetchWishlist()
          set({ entries, hydrated: true })
        } catch (error) {
          if (error instanceof ApiClientError && error.status === 401) {
            set({ entries: [], hydrated: true })
            return
          }
          throw error
        } finally {
          set({ syncing: false })
        }
      },

      has: (productId) => get().entries.some((entry) => entry.productId === productId),

      toggle: async (product) => {
        if (USE_MOCKS) {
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
        }

        const exists = get().has(product.id)
        set({ syncing: true })
        try {
          const entries = exists
            ? await wishlistApi.removeWishlistItem(product.slug)
            : await wishlistApi.addWishlistItem(product)
          set({ entries, hydrated: true })
          return !exists
        } finally {
          set({ syncing: false })
        }
      },

      remove: async (productId) => {
        if (USE_MOCKS) {
          set({ entries: get().entries.filter((entry) => entry.productId !== productId) })
          return
        }
        const entry = get().entries.find((e) => e.productId === productId)
        if (!entry) return
        set({ syncing: true })
        try {
          const entries = await wishlistApi.removeWishlistItem(entry.slug)
          set({ entries })
        } finally {
          set({ syncing: false })
        }
      },

      clear: () => set({ entries: [] }),
    }),
    {
      name: 'aurous-wishlist',
      partialize: (state) => (USE_MOCKS ? { entries: state.entries } : {}),
    },
  ),
)