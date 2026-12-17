import { apiClient, USE_MOCKS } from './client'
import { apiPost } from './http'
import { unwrapApiData } from './envelope'
import { mapApiUser, type ApiUser } from './userMapper'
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
  const { data } = await apiClient.post('/auth/login', {
    email: credentials.email,
    password: credentials.password,
    device_name: 'web',
  })
  const payload = unwrapApiData<{ user: ApiUser; token: string }>(data)
  return { user: mapApiUser(payload.user), token: payload.token }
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
  const { data } = await apiClient.post('/auth/register', {
    first_name: payload.firstName,
    last_name: payload.lastName,
    email: payload.email,
    password: payload.password,
    password_confirmation: payload.password,
    device_name: 'web',
  })
  const body = unwrapApiData<{ user: ApiUser; token: string }>(data)
  return { user: mapApiUser(body.user), token: body.token }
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
  const { data } = await apiClient.get('/auth/me')
  return mapApiUser(unwrapApiData<ApiUser>(data))
}

export async function logoutSession(): Promise<void> {
  if (USE_MOCKS) {
    await sleep(120)
    return
  }
  await apiPost<void>('/auth/logout')
}
