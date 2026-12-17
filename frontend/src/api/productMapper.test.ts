import { describe, expect, it } from 'vitest'
import { buildProductListParams } from './productMapper'

describe('buildProductListParams', () => {
  it('omits price filters when not set', () => {
    const params = buildProductListParams({ page: 1, pageSize: 6, sort: 'featured' })

    expect(params).not.toHaveProperty('price_min')
    expect(params).not.toHaveProperty('price_max')
    expect(params.sort).toBe('featured')
  })

  it('includes valid price_min and price_max', () => {
    const params = buildProductListParams({ minPrice: 50, maxPrice: 600, page: 1 })

    expect(params.price_min).toBe(50)
    expect(params.price_max).toBe(600)
  })

  it('omits non-finite price values', () => {
    const params = buildProductListParams({
      minPrice: Number.NaN,
      maxPrice: undefined,
      page: 1,
    })

    expect(params).not.toHaveProperty('price_min')
    expect(params).not.toHaveProperty('price_max')
  })
})