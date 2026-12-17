import axios from 'axios'
import type { AxiosInstance } from 'axios'
import { parseAxiosError } from './errors'

export const CART_MERGE_LOCK_KEY = 'aurous-cart-merge-lock'

export const API_URL = import.meta.env.VITE_API_URL ?? 'http://localhost:8000/api/v1'

/**
 * Explicit opt-in : seul `VITE_USE_MOCKS=false` active l’API Laravel.
 * Les échecs réseau/API ne basculent jamais vers les mocks.
 */
export const USE_MOCKS = import.meta.env.VITE_USE_MOCKS !== 'false'

if (import.meta.env.PROD && USE_MOCKS) {
  console.error(
    '[AUROUS] VITE_USE_MOCKS doit être "false" en production — les données factices ne doivent pas être exposées aux clients.',
  )
}

export const TOKEN_STORAGE_KEY = 'aurous-token'
export const CART_TOKEN_STORAGE_KEY = 'aurous-cart-token'

type AuthUnauthorizedListener = () => void

const authUnauthorizedListeners = new Set<AuthUnauthorizedListener>()

export function onAuthUnauthorized(listener: AuthUnauthorizedListener): () => void {
  authUnauthorizedListeners.add(listener)
  return () => authUnauthorizedListeners.delete(listener)
}

function notifyAuthUnauthorized(): void {
  authUnauthorizedListeners.forEach((listener) => listener())
}

export function getStoredToken(): string | null {
  try {
    return localStorage.getItem(TOKEN_STORAGE_KEY)
  } catch {
    return null
  }
}

export function setStoredToken(token: string | null): void {
  try {
    if (token) localStorage.setItem(TOKEN_STORAGE_KEY, token)
    else localStorage.removeItem(TOKEN_STORAGE_KEY)
  } catch {
    /* storage unavailable */
  }
}

export function getStoredCartToken(): string | null {
  try {
    return localStorage.getItem(CART_TOKEN_STORAGE_KEY)
  } catch {
    return null
  }
}

export function setStoredCartToken(token: string | null): void {
  try {
    if (token) localStorage.setItem(CART_TOKEN_STORAGE_KEY, token)
    else localStorage.removeItem(CART_TOKEN_STORAGE_KEY)
  } catch {
    /* storage unavailable */
  }
}

export const apiClient: AxiosInstance = axios.create({
  baseURL: API_URL,
  timeout: 15000,
  headers: { 'Content-Type': 'application/json' },
})

apiClient.interceptors.request.use((config) => {
  const token = getStoredToken()
  if (token) {
    config.headers.Authorization = `Bearer ${token}`
  }

  const cartToken = getStoredCartToken()
  if (cartToken) {
    config.headers['X-Cart-Token'] = cartToken
  }

  const locale = document.documentElement.lang || 'fr'
  config.headers['Accept-Language'] = locale
  return config
})

apiClient.interceptors.response.use(
  (response) => response,
  (error: unknown) => {
    const parsed = parseAxiosError(error)

    if (parsed.status === 401) {
      const url = axios.isAxiosError(error) ? error.config?.url ?? '' : ''
      if (!url.includes('/cart')) {
        setStoredToken(null)
        notifyAuthUnauthorized()
      }
    }

    if (parsed.status === 404 && parsed.code === 'CART_NOT_FOUND') {
      setStoredCartToken(null)
    }

    return Promise.reject(parsed)
  },
)

export { toApiError } from './errors'