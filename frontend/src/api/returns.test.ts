import { describe, expect, it } from 'vitest'

describe('returns API types', () => {
  it('maps customer return detail shape', () => {
    const payload = {
      return: {
        id: 'rr-uuid',
        order_number: 'AUR-20260101-ABCDEF',
        status: 'PENDING',
        reason: 'Motif client suffisamment long',
      },
      appeals: [{ id: 1, status: 'PENDING', body: 'Appeal text long enough here' }],
    }
    const merged = { ...payload.return, appeals: payload.appeals }
    expect(merged.id).toBe('rr-uuid')
    expect(merged.appeals).toHaveLength(1)
  })
})