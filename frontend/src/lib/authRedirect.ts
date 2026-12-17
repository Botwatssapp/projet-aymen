export const DEFAULT_POST_LOGIN_PATH = '/compte'

/**
 * Chemins internes relatifs uniquement (pas de scheme, pas de protocol-relative).
 */
export function isSafeInternalRedirect(path: string | null | undefined): path is string {
  if (path === null || path === undefined || path === '') {
    return false
  }
  if (!path.startsWith('/')) {
    return false
  }
  if (path.startsWith('//')) {
    return false
  }
  if (path.includes('://')) {
    return false
  }
  return true
}

export function resolvePostLoginPath(
  redirectParam: string | null,
  stateFrom: unknown,
): string {
  if (isSafeInternalRedirect(redirectParam)) {
    return redirectParam
  }
  if (typeof stateFrom === 'string' && isSafeInternalRedirect(stateFrom)) {
    return stateFrom
  }
  return DEFAULT_POST_LOGIN_PATH
}

export function buildLoginRedirectPath(returnPath: string): string {
  const safe = isSafeInternalRedirect(returnPath) ? returnPath : '/'
  return `/connexion?${new URLSearchParams({ redirect: safe }).toString()}`
}

/** Lit `redirect` depuis une chaîne de recherche (`?redirect=…` ou `redirect=…`). */
export function readRedirectSearchParam(search: string): string | null {
  const normalized = search.startsWith('?') ? search.slice(1) : search
  if (!normalized) {
    return null
  }
  return new URLSearchParams(normalized).get('redirect')
}

/** Extrait `from` depuis `location.state` ou l’état brut `history.state` (RR7). */
export function extractLoginRedirectStateFrom(state: unknown): unknown {
  if (state === null || state === undefined) {
    return undefined
  }
  if (typeof state === 'string') {
    return state
  }
  if (typeof state !== 'object') {
    return undefined
  }
  if ('from' in state) {
    return (state as { from: unknown }).from
  }
  if ('usr' in state) {
    const usr = (state as { usr: unknown }).usr
    if (usr !== null && typeof usr === 'object' && 'from' in usr) {
      return (usr as { from: unknown }).from
    }
  }
  return undefined
}

/**
 * Chemin à mémoriser au premier affichage de la page login (null si défaut client).
 */
export function captureInitialPostLoginPath(
  redirectParam: string | null,
  stateFrom: unknown,
): string | null {
  const path = resolvePostLoginPath(redirectParam, stateFrom)
  return path === DEFAULT_POST_LOGIN_PATH ? null : path
}

export interface PostLoginDestinationContext {
  redirectParam: string | null
  stateFrom: unknown
  windowSearch?: string
  historyState?: unknown
}

/**
 * Après connexion : destination préservée d’abord, puis relecture défensive
 * (query courante + état route / history).
 */
export function resolvePostLoginDestination(
  preservedDestination: string | null | undefined,
  contextual: PostLoginDestinationContext,
): string {
  if (isSafeInternalRedirect(preservedDestination)) {
    return preservedDestination
  }

  const fromWindow =
    contextual.windowSearch !== undefined
      ? readRedirectSearchParam(contextual.windowSearch)
      : null

  const redirectParam = fromWindow ?? contextual.redirectParam
  const routerStateFrom = extractLoginRedirectStateFrom(contextual.stateFrom)
  const historyStateFrom = extractLoginRedirectStateFrom(contextual.historyState)

  return resolvePostLoginPath(
    redirectParam,
    routerStateFrom ?? historyStateFrom,
  )
}