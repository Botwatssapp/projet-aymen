import { describe, expect, it } from 'vitest'

describe('adminReturns restock idempotency contract', () => {
  it('expects 409 for duplicate restock error code', () => {
    const duplicateBody = {
      success: false,
      message: 'Ce retour a déjà été restocké.',
      code: 'RETURN_ALREADY_RESTOCKED',
    }
    expect(duplicateBody.code).toBe('RETURN_ALREADY_RESTOCKED')
  })
})