import { describe, expect, it, vi, afterEach } from 'vitest'

vi.mock('@/api/client', () => ({
  USE_MOCKS: false,
  apiClient: { get: vi.fn() },
}))

describe('AdminDashboard real API mode', () => {
  afterEach(() => {
    vi.resetModules()
  })

  it('does not import legacy admin mock data module', async () => {
    const fs = await import('node:fs')
    const path = await import('node:path')
    const file = path.join(process.cwd(), 'src/pages/admin/AdminDashboard.tsx')
    const source = fs.readFileSync(file, 'utf8')
    expect(source.includes('@/data/admin')).toBe(false)
  })

  it('loads dashboard fetch from admin API module', async () => {
    const fs = await import('node:fs')
    const path = await import('node:path')
    const file = path.join(process.cwd(), 'src/pages/admin/AdminDashboard.tsx')
    const source = fs.readFileSync(file, 'utf8')
    expect(source.includes('fetchAdminDashboard')).toBe(true)
    expect(source.includes('adminDashboardMapper')).toBe(true)
  })
})