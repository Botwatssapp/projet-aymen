import { describe, expect, it } from 'vitest'
import { mapApiOrderToOrder, normalizeOrderStatus } from './orderMapper'
import type { ApiOrder } from './orderTypes'

describe('orderMapper', () => {
  it('normalise les statuts API', () => {
    expect(normalizeOrderStatus('PENDING')).toBe('pending')
    expect(normalizeOrderStatus('PAYMENT_PENDING')).toBe('payment_pending')
  })

  it('mappe les totaux et snapshots article', () => {
    const api: ApiOrder = {
      id: '550e8400-e29b-41d4-a716-446655440000',
      order_number: 'AUR-TEST-001',
      status: 'PENDING',
      status_label: 'En attente',
      payment_status: 'unpaid',
      payment_status_label: 'Non payée',
      is_cancellable: true,
      currency: 'MAD',
      totals: {
        subtotal: 100,
        discount_total: 10,
        tax_total: 0,
        shipping_total: 35,
        grand_total: 125,
        paid_total: 0,
        refunded_total: 0,
        outstanding: 125,
      },
      coupon_code: null,
      customer: { email: 'a@b.ma', phone: null, note: null },
      items: [
        {
          id: 1,
          name: 'Huile snapshot',
          sku: 'SKU-1',
          variant_label: '50 ml',
          unit_price: 100,
          quantity: 1,
          discount_total: 0,
          line_total: 100,
          product_slug: 'huile-argan-bio-pure',
        },
      ],
      addresses: {
        shipping: {
          first_name: 'Ada',
          last_name: 'Test',
          line1: 'Rue 1',
          city: 'Agadir',
          country_code: 'MA',
        },
      },
      placed_at: '2026-01-01T10:00:00Z',
      paid_at: null,
      created_at: '2026-01-01T10:00:00Z',
    }

    const order = mapApiOrderToOrder(api)
    expect(order.reference).toBe('AUR-TEST-001')
    expect(order.total).toBe(125)
    expect(order.lines[0].name).toBe('Huile snapshot')
    expect(order.lines[0].lineTotal).toBe(100)
    expect(order.address.city).toBe('Agadir')
  })
})