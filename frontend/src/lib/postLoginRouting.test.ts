import { describe, expect, it, vi, beforeEach } from 'vitest'
import { DEFAULT_POST_LOGIN_PATH } from './authRedirect'
import {
  STAFF_HOME_PATH,
  hasPostLoginDeepLinkIntent,
  isAdminAreaPath,
  resolveAuthenticatedPostLoginRoute,
  resolveIntendedDeepLink,
  resolveStaffBackofficeAccess,
} from './postLoginRouting'
import type { User } from '@/types'

vi.mock('@/api/admin', () => ({
  fetchAdminMe: vi.fn(),
}))

vi.mock('@/api/client', () => ({
  USE_MOCKS: false,
}))

import { fetchAdminMe } from '@/api/admin'

const adminUser: User = {
  id: '1',
  firstName: 'A',
  lastName: 'B',
  email: 'a@test.com',
  loyaltyPoints: 0,
  tier: 'Administrateur',
  createdAt: '2025-01-01',
  role: 'admin',
}

const customerUser: User = {
  ...adminUser,
  email: 'c@test.com',
  role: 'customer',
  tier: 'Client',
}

describe('postLoginRouting', () => {
  beforeEach(() => {
    vi.mocked(fetchAdminMe).mockReset()
  })

  describe('resolveAuthenticatedPostLoginRoute', () => {
    it('admin staff defaults to /admin on plain /connexion', () => {
      expect(resolveAuthenticatedPostLoginRoute(true, null)).toBe(STAFF_HOME_PATH)
    })

    it('client defaults to /compte', () => {
      expect(resolveAuthenticatedPostLoginRoute(false, null)).toBe(DEFAULT_POST_LOGIN_PATH)
    })

    it('staff honors authorized admin deep link', () => {
      expect(resolveAuthenticatedPostLoginRoute(true, '/admin/commandes')).toBe('/admin/commandes')
    })

    it('client blocked from admin deep link', () => {
      expect(resolveAuthenticatedPostLoginRoute(false, '/admin')).toBe(DEFAULT_POST_LOGIN_PATH)
      expect(resolveAuthenticatedPostLoginRoute(false, '/admin/catalogue')).toBe(
        DEFAULT_POST_LOGIN_PATH,
      )
    })

    it('client may reach storefront deep link', () => {
      expect(resolveAuthenticatedPostLoginRoute(false, '/commande')).toBe('/commande')
    })

    it('staff cannot post-login deep link into /compte', () => {
      expect(resolveAuthenticatedPostLoginRoute(true, '/compte')).toBe(STAFF_HOME_PATH)
      expect(resolveAuthenticatedPostLoginRoute(true, '/compte/commandes')).toBe(STAFF_HOME_PATH)
    })

    it('client may deep link to /compte subpaths', () => {
      expect(resolveAuthenticatedPostLoginRoute(false, '/compte/commandes')).toBe(
        '/compte/commandes',
      )
    })

    it('rejects unsafe deep links via isSafeInternalRedirect guard', () => {
      expect(resolveAuthenticatedPostLoginRoute(true, '//evil.com')).toBe(STAFF_HOME_PATH)
      expect(resolveAuthenticatedPostLoginRoute(false, 'https://evil.com')).toBe(
        DEFAULT_POST_LOGIN_PATH,
      )
    })

    it('manager without backoffice falls back to /compte', () => {
      expect(resolveAuthenticatedPostLoginRoute(false, null)).toBe(DEFAULT_POST_LOGIN_PATH)
    })
  })

  describe('resolveStaffBackofficeAccess', () => {
    it('returns true when admin/me succeeds with backoffice', async () => {
      vi.mocked(fetchAdminMe).mockResolvedValue({
        user: { id: '1', first_name: 'A', last_name: 'B', email: 'a@test.com' },
        capabilities: {
          backoffice: true,
          is_administrator: true,
          is_manager: false,
          permissions: ['analytics.view'],
        },
      })
      await expect(resolveStaffBackofficeAccess(customerUser)).resolves.toBe(true)
    })

    it('returns false on 403 (client or manager sans permission)', async () => {
      vi.mocked(fetchAdminMe).mockRejectedValue(
        new (await import('@/api/errors')).ApiClientError('Forbidden', 403),
      )
      await expect(resolveStaffBackofficeAccess(customerUser)).resolves.toBe(false)
    })
  })

  describe('deep link intent', () => {
    it('detects state.from without query', () => {
      expect(
        hasPostLoginDeepLinkIntent(null, {
          redirectParam: null,
          stateFrom: { from: '/admin' },
        }),
      ).toBe(true)
    })

    it('resolveIntendedDeepLink from state.from', () => {
      expect(
        resolveIntendedDeepLink(null, {
          redirectParam: null,
          stateFrom: { from: '/panier' },
        }),
      ).toBe('/panier')
    })

    it('no intent on plain connexion', () => {
      expect(
        hasPostLoginDeepLinkIntent(null, {
          redirectParam: null,
          stateFrom: null,
        }),
      ).toBe(false)
      expect(
        resolveIntendedDeepLink(null, {
          redirectParam: null,
          stateFrom: null,
        }),
      ).toBeNull()
    })
  })

  describe('isAdminAreaPath', () => {
    it('identifies admin routes', () => {
      expect(isAdminAreaPath('/admin')).toBe(true)
      expect(isAdminAreaPath('/admin/orders')).toBe(true)
      expect(isAdminAreaPath('/compte')).toBe(false)
    })
  })
})
