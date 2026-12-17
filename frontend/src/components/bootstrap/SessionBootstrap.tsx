import { useEffect } from 'react'
import { fetchCurrentUser } from '@/api/auth'
import { getStoredCartToken, onAuthUnauthorized, USE_MOCKS } from '@/api/client'
import { useAuthStore } from '@/store/auth'
import { useCartStore } from '@/store/cart'
import { useWishlistStore } from '@/store/wishlist'

export function SessionBootstrap() {
  const token = useAuthStore((state) => state.token)
  const setUser = useAuthStore.setState

  const hydrateCart = useCartStore((state) => state.hydrate)
  const mergeGuestIntoAccount = useCartStore((state) => state.mergeGuestIntoAccount)
  const hydrateWishlist = useWishlistStore((state) => state.hydrate)

  useEffect(() => {
    const unsubscribe = onAuthUnauthorized(() => {
      useAuthStore.getState().logout()
    })
    return unsubscribe
  }, [])

  useEffect(() => {
    if (USE_MOCKS || !token) return

    let cancelled = false

    ;(async () => {
      try {
        const user = await fetchCurrentUser()
        if (!cancelled) {
          setUser({ user, error: null })
          if (getStoredCartToken()) {
            await mergeGuestIntoAccount()
          } else {
            await hydrateCart()
          }
        }
      } catch {
        if (!cancelled) {
          useAuthStore.getState().logout()
        }
      }
    })()

    return () => {
      cancelled = true
    }
  }, [token, setUser, mergeGuestIntoAccount, hydrateCart])

  useEffect(() => {
    if (USE_MOCKS || token) return
    void hydrateCart()
  }, [hydrateCart, token])

  useEffect(() => {
    if (USE_MOCKS || !token) return
    void hydrateWishlist()
  }, [hydrateWishlist, token])

  return null
}

export default SessionBootstrap