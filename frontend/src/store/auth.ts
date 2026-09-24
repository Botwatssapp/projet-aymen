import { create } from 'zustand'
import { persist } from 'zustand/middleware'
import * as authApi from '@/api/auth'
import { setStoredToken } from '@/api/client'
import type { User } from '@/types'

interface AuthState {
  user: User | null
  token: string | null
  status: 'idle' | 'loading'
  error: string | null
  login: (email: string, password: string) => Promise<boolean>
  register: (payload: authApi.RegisterPayload) => Promise<boolean>
  logout: () => void
  clearError: () => void
}

export const useAuthStore = create<AuthState>()(
  persist(
    (set) => ({
      user: null,
      token: null,
      status: 'idle',
      error: null,

      login: async (email, password) => {
        set({ status: 'loading', error: null })
        try {
          const { user, token } = await authApi.login({ email, password })
          setStoredToken(token)
          set({ user, token, status: 'idle' })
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
          set({ user, token, status: 'idle' })
          return true
        } catch {
          set({ status: 'idle', error: 'auth.invalid' })
          return false
        }
      },

      logout: () => {
        setStoredToken(null)
        set({ user: null, token: null, error: null })
      },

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
