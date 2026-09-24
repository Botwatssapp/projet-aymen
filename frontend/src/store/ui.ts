import { create } from 'zustand'
import { persist } from 'zustand/middleware'
import { applyDocumentLocale, DEFAULT_LOCALE } from '@/i18n'
import i18n from '@/i18n'
import type { CurrencyCode, Locale } from '@/types'

export type ToastTone = 'success' | 'error' | 'info'

export interface Toast {
  id: string
  title: string
  description?: string
  tone: ToastTone
}

interface UiState {
  language: Locale
  currency: CurrencyCode
  cartDrawerOpen: boolean
  mobileMenuOpen: boolean
  searchOpen: boolean
  toasts: Toast[]
  setLanguage: (language: Locale) => void
  setCurrency: (currency: CurrencyCode) => void
  openCartDrawer: () => void
  closeCartDrawer: () => void
  toggleMobileMenu: (open?: boolean) => void
  toggleSearch: (open?: boolean) => void
  pushToast: (toast: Omit<Toast, 'id'>) => void
  dismissToast: (id: string) => void
}

let toastSeed = 0

export const useUiStore = create<UiState>()(
  persist(
    (set) => ({
      language: DEFAULT_LOCALE,
      currency: 'MAD',
      cartDrawerOpen: false,
      mobileMenuOpen: false,
      searchOpen: false,
      toasts: [],

      setLanguage: (language) => {
        void i18n.changeLanguage(language)
        applyDocumentLocale(language)
        set({ language })
      },

      setCurrency: (currency) => set({ currency }),

      openCartDrawer: () => set({ cartDrawerOpen: true, mobileMenuOpen: false }),
      closeCartDrawer: () => set({ cartDrawerOpen: false }),

      toggleMobileMenu: (open) =>
        set((state) => ({ mobileMenuOpen: open ?? !state.mobileMenuOpen })),

      toggleSearch: (open) => set((state) => ({ searchOpen: open ?? !state.searchOpen })),

      pushToast: (toast) => {
        toastSeed += 1
        const id = `toast-${toastSeed}`
        set((state) => ({ toasts: [...state.toasts, { ...toast, id }] }))
        setTimeout(() => {
          set((state) => ({ toasts: state.toasts.filter((item) => item.id !== id) }))
        }, 4200)
      },

      dismissToast: (id) =>
        set((state) => ({ toasts: state.toasts.filter((item) => item.id !== id) })),
    }),
    {
      name: 'aurous-ui',
      partialize: (state) => ({ language: state.language, currency: state.currency }),
      onRehydrateStorage: () => (state) => {
        if (!state) return
        void i18n.changeLanguage(state.language)
        applyDocumentLocale(state.language)
      },
    },
  ),
)
