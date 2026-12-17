import type { AdminMeResponse } from '@/api/admin'
import { ApiClientError } from '@/api/errors'

export type AccountGuardDecision =
  | { kind: 'loading' }
  | { kind: 'redirect_login' }
  | { kind: 'redirect_staff_home' }
  | { kind: 'allow' }

/**
 * Décision garde espace client : l’API admin/me fait foi pour backoffice (pas le seul rôle front).
 */
export function resolveAccountGuardDecision(input: {
  hasToken: boolean
  hasUser: boolean
  isLoading: boolean
  data?: AdminMeResponse
  error: unknown
}): AccountGuardDecision {
  if (!input.hasToken || !input.hasUser) {
    return { kind: 'redirect_login' }
  }

  if (input.isLoading) {
    return { kind: 'loading' }
  }

  const apiError = input.error instanceof ApiClientError ? input.error : null

  if (apiError?.status === 401) {
    return { kind: 'redirect_login' }
  }

  if (input.data?.capabilities?.backoffice) {
    return { kind: 'redirect_staff_home' }
  }

  // 403 client, gestionnaire sans backoffice, ou absence de données staff
  return { kind: 'allow' }
}