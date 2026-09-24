import { apiClient, USE_MOCKS } from './client'
import { demoAdmin, demoUser } from '@/data/account'
import { sleep } from '@/lib/utils'
import type { User } from '@/types'

export interface Credentials {
  email: string
  password: string
}

export interface RegisterPayload extends Credentials {
  firstName: string
  lastName: string
}

export interface AuthResponse {
  user: User
  token: string
}

export async function login(credentials: Credentials): Promise<AuthResponse> {
  if (USE_MOCKS) {
    await sleep(420)
    if (!credentials.email.includes('@') || credentials.password.length < 6) {
      throw new Error('invalid-credentials')
    }
    const isAdmin = credentials.email.trim().toLowerCase().startsWith('admin')
    const base = isAdmin ? demoAdmin : demoUser
    return { user: { ...base, email: credentials.email }, token: 'mock-token' }
  }
  const { data } = await apiClient.post<AuthResponse>('/auth/login', credentials)
  return data
}

export async function register(payload: RegisterPayload): Promise<AuthResponse> {
  if (USE_MOCKS) {
    await sleep(520)
    return {
      user: {
        ...demoUser,
        id: `u-${Date.now()}`,
        firstName: payload.firstName,
        lastName: payload.lastName,
        email: payload.email,
        loyaltyPoints: 100,
        tier: 'Amber Initiate',
        createdAt: new Date().toISOString(),
      },
      token: 'mock-token',
    }
  }
  const { data } = await apiClient.post<AuthResponse>('/auth/register', payload)
  return data
}

export async function requestPasswordReset(email: string): Promise<void> {
  if (USE_MOCKS) {
    await sleep(400)
    return
  }
  await apiClient.post('/auth/forgot-password', { email })
}

export async function resetPassword(token: string, password: string): Promise<void> {
  if (USE_MOCKS) {
    await sleep(400)
    return
  }
  await apiClient.post('/auth/reset-password', { token, password })
}

export async function fetchCurrentUser(): Promise<User> {
  if (USE_MOCKS) {
    await sleep(160)
    return demoUser
  }
  const { data } = await apiClient.get<User>('/auth/me')
  return data
}
