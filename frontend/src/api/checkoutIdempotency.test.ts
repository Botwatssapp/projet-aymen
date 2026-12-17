import { describe, expect, it, beforeEach, vi } from 'vitest'
import { beginCheckoutAttempt, clearCheckoutAttempt, ensureCheckoutAttempt, getCheckoutIdempotencyKey } from './checkoutIdempotency'

describe('checkoutIdempotency', () => {
  beforeEach(() => {
    clearCheckoutAttempt()
    vi.stubGlobal('crypto', { randomUUID: () => '00000000-0000-4000-8000-000000000099' })
  })

  it('réutilise la même clé pour une tentative en cours', () => {
    const first = beginCheckoutAttempt()
    const second = getCheckoutIdempotencyKey()
    expect(second).toBe(first)
    expect(ensureCheckoutAttempt()).toBe(first)
  })

  it('génère une nouvelle clé après clear', () => {
    const first = beginCheckoutAttempt()
    clearCheckoutAttempt()
    vi.stubGlobal('crypto', { randomUUID: () => '00000000-0000-4000-8000-000000000188' })
    const second = beginCheckoutAttempt()
    expect(second).not.toBe(first)
  })
})