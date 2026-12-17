import { create } from 'zustand'
import { persist } from 'zustand/middleware'
import * as authApi from '@/api/auth'
import { purgeAdminMeQueries } from '@/api/adminSessionQueries'
import { setStoredToken, USE_MOCKS } from '@/api/client'
import { useCartStore } from '@/store/cart'
import { useWishlistStore } from '@/store/wishlist'
import type { User } from '@/types'

interface AuthState {
  user: User | null
  token: string | null
  status: 'idle' | 'loading'
  error: string | null
  login: (email: string, password: string) => Promise<boolean>
  register: (payload: authApi.RegisterPayload) => Promise<boolean>
  logout: () => void
  setUser: (user: User) => void
  clearError: () => void
}

export const useAuthStore = create<AuthState>()(
  persist(
    (set, get) => ({
      user: null,
      token: null,
      status: 'idle',
      error: null,

      login: async (email, password) => {
        set({ status: 'loading', error: null })
        try {
          const { user, token } = await authApi.login({ email, password })
          setStoredToken(token)
          purgeAdminMeQueries()
          set({ user, token, status: 'idle' })
          if (!USE_MOCKS) {
            const merged = await useCartStore.getState().mergeGuestIntoAccount()
            if (!merged) {
              await useCartStore.getState().hydrate()
            }
          }
          return true
        } catch {
          set({ status: 'idle', error: 'auth.invalid' })
          return false
        }
      },

      register: async (payload) => {
        set({ status: 'loading', error: null })
        try {
          const { user, token } = await authApi.register(payload)
          setStoredToken(token)
          purgeAdminMeQueries()
          set({ user, token, status: 'idle' })
          if (!USE_MOCKS) {
            const merged = await useCartStore.getState().mergeGuestIntoAccount()
            if (!merged) {
              await useCartStore.getState().hydrate()
            }
          }
          return true
        } catch {
          set({ status: 'idle', error: 'auth.invalid' })
          return false
        }
      },

      logout: () => {
        const hadToken = Boolean(get().token)
        setStoredToken(null)
        purgeAdminMeQueries()
        set({ user: null, token: null, error: null })
        if (hadToken && !USE_MOCKS) {
          void authApi.logoutSession().catch(() => undefined)
        }
        useWishlistStore.getState().clear()
        if (!USE_MOCKS) {
          void useCartStore.getState().resetForGuestSession()
        }
      },

      setUser: (user) => set({ user }),

      clearError: () => set({ error: null }),
    }),
    {
      name: 'aurous-auth',
      partialize: (state) => ({ user: state.user, token: state.token }),
      onRehydrateStorage: () => (state) => {
        if (state?.token) setStoredToken(state.token)
      },
    },
  ),
)

export function useIsAuthenticated(): boolean {
  return useAuthStore((state) => Boolean(state.user))
}
