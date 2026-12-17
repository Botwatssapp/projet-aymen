import { QueryClient } from '@tanstack/react-query'
import { describe, expect, it } from 'vitest'
import {
  adminMeQueryKey,
  bindQueryClientForAuth,
  purgeAdminMeQueries,
} from './adminSessionQueries'

describe('adminSessionQueries', () => {
  it('uses token-aware query keys so sessions do not share cache', () => {
    expect(adminMeQueryKey('token-a')).toEqual(['admin', 'me', 'token-a'])
    expect(adminMeQueryKey('token-b')).toEqual(['admin', 'me', 'token-b'])
    expect(adminMeQueryKey(null)).toEqual(['admin', 'me', ''])
    expect(adminMeQueryKey('token-a')).not.toEqual(adminMeQueryKey('token-b'))
  })

  it('purgeAdminMeQueries removes all back-office query caches', () => {
    const client = new QueryClient()
    bindQueryClientForAuth(client)

    client.setQueryData(adminMeQueryKey('old-token'), { stale: true })
    client.setQueryData(adminMeQueryKey('new-token'), { ok: true })
    client.setQueryData(['admin', 'orders', 'list', {}], { orders: [] })
    client.setQueryData(['admin', 'dashboard'], { kpis: [] })

    purgeAdminMeQueries()

    expect(client.getQueryData(adminMeQueryKey('old-token'))).toBeUndefined()
    expect(client.getQueryData(adminMeQueryKey('new-token'))).toBeUndefined()
    expect(client.getQueryData(['admin', 'orders', 'list', {}])).toBeUndefined()
    expect(client.getQueryData(['admin', 'dashboard'])).toBeUndefined()
  })
})