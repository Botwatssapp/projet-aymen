import { describe, expect, it } from 'vitest'
import { readFileSync } from 'node:fs'
import { join } from 'node:path'

describe('AdminOrders real API mode', () => {
  it('does not import admin mock orders', () => {
    const source = readFileSync(join(process.cwd(), 'src/pages/admin/AdminOrders.tsx'), 'utf8')
    expect(source.includes('@/data/admin')).toBe(false)
    expect(source.includes('fetchAdminOrdersPage')).toBe(false)
    expect(source.includes('useAdminOrdersPage')).toBe(true)
  })
})