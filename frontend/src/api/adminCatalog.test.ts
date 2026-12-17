import { describe, expect, it, vi, beforeEach } from 'vitest'

vi.mock('./client', () => ({
  apiClient: {
    post: vi.fn(),
    get: vi.fn(),
  },
}))

vi.mock('./http', () => ({
  apiGet: vi.fn(),
  apiGetPaginated: vi.fn(),
  apiPatch: vi.fn(),
  apiPost: vi.fn(),
}))

import { apiGetPaginated } from './http'
import { fetchAdminProductsPage } from './adminCatalog'

describe('adminCatalog', () => {
  beforeEach(() => {
    vi.mocked(apiGetPaginated).mockReset()
  })

  it('fetchAdminProductsPage forwards page parameter', async () => {
    vi.mocked(apiGetPaginated).mockResolvedValue({
      items: [{ id: 'p1', name: 'Test', slug: 'test', price: 10 }],
      meta: { current_page: 2, last_page: 5, total: 50, per_page: 20 },
    })

    const result = await fetchAdminProductsPage({ page: 2, per_page: 20, q: 'huile' })
    expect(apiGetPaginated).toHaveBeenCalledWith('/admin/products', {
      params: { page: 2, per_page: 20, q: 'huile' },
    })
    expect(result.meta.current_page).toBe(2)
    expect(result.items).toHaveLength(1)
  })
})