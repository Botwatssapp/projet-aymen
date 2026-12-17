import { describe, expect, it } from 'vitest'
import {
  hasSalesTrendData,
  isDashboardEmpty,
  mapAdminDashboardKpis,
  mapRecentOrderStatus,
} from './adminDashboardMapper'
import type { AdminDashboardApiResponse } from './adminDashboardTypes'

const sample: AdminDashboardApiResponse = {
  total_orders: 10,
  pending_orders: 2,
  total_customers: 5,
  published_products: 3,
  total_sales: 1000,
  currency: 'MAD',
  paid_orders_count: 4,
  average_order_value: 250,
  sales_trend: [
    { date: '2026-01-01', label: 'LUN', total: 0, currency: 'MAD' },
    { date: '2026-01-02', label: 'MAR', total: 250, currency: 'MAD' },
  ],
  recent_orders: [],
}

describe('adminDashboardMapper', () => {
  it('maps KPI cards from API payload', () => {
    const kpis = mapAdminDashboardKpis(sample)
    expect(kpis).toHaveLength(4)
    expect(kpis[1].value).toBe('10')
    expect(kpis[1].hint).toContain('2')
  })

  it('detects sales trend data', () => {
    expect(hasSalesTrendData(sample.sales_trend)).toBe(true)
    expect(hasSalesTrendData([{ ...sample.sales_trend[0], total: 0 }])).toBe(false)
  })

  it('detects empty dashboard', () => {
    expect(
      isDashboardEmpty({
        ...sample,
        total_orders: 0,
        total_sales: 0,
        sales_trend: sample.sales_trend.map((p) => ({ ...p, total: 0 })),
      }),
    ).toBe(true)
  })

  it('normalizes recent order status', () => {
    expect(mapRecentOrderStatus('PAID')).toBe('paid')
  })
})