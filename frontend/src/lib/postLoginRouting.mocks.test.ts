import { describe, expect, it, vi } from 'vitest'
import type { User } from '@/types'

vi.mock('@/api/client', () => ({
  USE_MOCKS: true,
}))

vi.mock('@/api/admin', () => ({
  fetchAdminMe: vi.fn(),
}))

import { resolveStaffBackofficeAccess } from './postLoginRouting'

const base: User = {
  id: '1',
  firstName: 'A',
  lastName: 'B',
  email: 'a@test.com',
  loyaltyPoints: 0,
  tier: 'T',
  createdAt: '2025-01-01',
  role: 'customer',
}

describe('resolveStaffBackofficeAccess (USE_MOCKS)', () => {
  it('grants backoffice to admin and manager roles only', async () => {
    await expect(resolveStaffBackofficeAccess({ ...base, role: 'admin' })).resolves.toBe(true)
    await expect(resolveStaffBackofficeAccess({ ...base, role: 'manager' })).resolves.toBe(true)
    await expect(resolveStaffBackofficeAccess({ ...base, role: 'customer' })).resolves.toBe(false)
  })
})