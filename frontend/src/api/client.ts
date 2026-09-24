import axios from 'axios'
import type { AxiosInstance } from 'axios'

export const API_URL = import.meta.env.VITE_API_URL ?? 'http://localhost:8000/api/v1'

/**
 * While the backend is still being wired up the hooks resolve against the mock
 * dataset. Flip VITE_USE_MOCKS to "false" to hit the live API instead.
 */
export const USE_MOCKS = import.meta.env.VITE_USE_MOCKS !== 'false'

export const TOKEN_STORAGE_KEY = 'aurous-token'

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
    /* storage unavailable (private mode) — session stays in memory */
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
  const locale = document.documentElement.lang || 'fr'
  config.headers['Accept-Language'] = locale
  return config
})

apiClient.interceptors.response.use(
  (response) => response,
  (error: unknown) => {
    if (axios.isAxiosError(error) && error.response?.status === 401) {
      setStoredToken(null)
    }
    return Promise.reject(error)
  },
)

export interface ApiError {
  status: number
  message: string
}

export function toApiError(error: unknown): ApiError {
  if (axios.isAxiosError(error)) {
    const data = error.response?.data as { message?: string; detail?: string } | undefined
    return {
      status: error.response?.status ?? 0,
      message: data?.message ?? data?.detail ?? error.message,
    }
  }
  if (error instanceof Error) return { status: 0, message: error.message }
  return { status: 0, message: 'Unknown error' }
}
