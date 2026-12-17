import { fetchAdminMe } from '@/api/admin'
import { USE_MOCKS } from '@/api/client'
import { ApiClientError } from '@/api/errors'
import type { User } from '@/types'
import {
  DEFAULT_POST_LOGIN_PATH,
  type PostLoginDestinationContext,
  extractLoginRedirectStateFrom,
  isSafeInternalRedirect,
  readRedirectSearchParam,
  resolvePostLoginDestination,
} from '@/lib/authRedirect'

export const STAFF_HOME_PATH = '/admin'

/** Point d’entrée auth unique côté storefront. */
export const LOGIN_PATH = '/connexion'

export function isAdminAreaPath(path: string): boolean {
  return path === STAFF_HOME_PATH || path.startsWith(`${STAFF_HOME_PATH}/`)
}

export function isAccountAreaPath(path: string): boolean {
  return path === DEFAULT_POST_LOGIN_PATH || path.startsWith(`${DEFAULT_POST_LOGIN_PATH}/`)
}

export function hasPostLoginDeepLinkIntent(
  preservedDestination: string | null | undefined,
  contextual: PostLoginDestinationContext,
): boolean {
  if (isSafeInternalRedirect(preservedDestination)) {
    return true
  }

  const fromWindow =
    contextual.windowSearch !== undefined
      ? readRedirectSearchParam(contextual.windowSearch)
      : null
  const redirectParam = fromWindow ?? contextual.redirectParam
  if (isSafeInternalRedirect(redirectParam)) {
    return true
  }

  const routerStateFrom = extractLoginRedirectStateFrom(contextual.stateFrom)
  const historyStateFrom = extractLoginRedirectStateFrom(contextual.historyState)
  const stateFrom = routerStateFrom ?? historyStateFrom
  return typeof stateFrom === 'string' && isSafeInternalRedirect(stateFrom)
}

/** Destination demandée avant login (query, state ou ref), sans appliquer le rôle. */
export function resolveIntendedDeepLink(
  preservedDestination: string | null | undefined,
  contextual: PostLoginDestinationContext,
): string | null {
  if (!hasPostLoginDeepLinkIntent(preservedDestination, contextual)) {
    return null
  }

  const dest = resolvePostLoginDestination(preservedDestination, contextual)
  return isSafeInternalRedirect(dest) ? dest : null
}

/**
 * Règles post-login après vérification backend (admin/me ou équivalent mock).
 */
export function resolveAuthenticatedPostLoginRoute(
  canAccessBackoffice: boolean,
  deepLink: string | null,
): string {
  if (deepLink && isSafeInternalRedirect(deepLink)) {
    if (canAccessBackoffice && isAccountAreaPath(deepLink)) {
      return STAFF_HOME_PATH
    }
    if (isAdminAreaPath(deepLink)) {
      return canAccessBackoffice ? deepLink : DEFAULT_POST_LOGIN_PATH
    }
    return deepLink
  }

  return canAccessBackoffice ? STAFF_HOME_PATH : DEFAULT_POST_LOGIN_PATH
}

/**
 * Capacité back-office : API `GET /admin/me` (403 = pas d’accès staff).
 * En mock : `admin` et `manager` uniquement — pas d’inférence de permissions sans API.
 */
export async function resolveStaffBackofficeAccess(user: User | null): Promise<boolean> {
  if (!user) {
    return false
  }

  if (USE_MOCKS) {
    return user.role === 'admin' || user.role === 'manager'
  }

  try {
    const me = await fetchAdminMe()
    return Boolean(me.capabilities?.backoffice)
  } catch (error) {
    if (error instanceof ApiClientError) {
      if (error.status === 403 || error.status === 401) {
        return false
      }
    }
    return false
  }
}