import type { AdminMeResponse } from '@/api/admin'
import { ApiClientError } from '@/api/errors'

export type AdminGuardDecision =
  | { kind: 'loading' }
  | { kind: 'redirect_login' }
  | { kind: 'redirect_home' }
  | { kind: 'allow' }

export function resolveAdminGuardDecision(input: {
  useMocks: boolean
  hasToken: boolean
  hasUser: boolean
  mockUserRole?: string
  isLoading: boolean
  data?: AdminMeResponse
  error: unknown
}): AdminGuardDecision {
  if (!input.hasToken || !input.hasUser) {
    return { kind: 'redirect_login' }
  }

  if (input.useMocks) {
    if (input.mockUserRole === 'admin' || input.mockUserRole === 'manager') {
      return { kind: 'allow' }
    }
    return { kind: 'redirect_home' }
  }

  if (input.isLoading) {
    return { kind: 'loading' }
  }

  const apiError = input.error instanceof ApiClientError ? input.error : null

  if (apiError?.status === 401) {
    return { kind: 'redirect_login' }
  }

  if (apiError?.status === 403) {
    return { kind: 'redirect_home' }
  }

  if (input.data?.capabilities?.backoffice) {
    return { kind: 'allow' }
  }

  if (apiError) {
    return { kind: 'redirect_login' }
  }

  return { kind: 'redirect_home' }
}