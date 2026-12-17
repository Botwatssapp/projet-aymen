import type { QueryClient } from '@tanstack/react-query'

let boundClient: QueryClient | undefined

export function bindQueryClientForAuth(client: QueryClient): void {
  boundClient = client
}

export const adminMeQueryRoot = ['admin', 'me'] as const

export function adminMeQueryKey(token: string | null | undefined): readonly ['admin', 'me', string] {
  return [...adminMeQueryRoot, token ?? ''] as const
}

/** Supprime toutes les requêtes back-office (admin/me, commandes, tableau de bord, etc.). */
export function purgeAdminMeQueries(): void {
  boundClient?.removeQueries({ queryKey: ['admin'] })
}