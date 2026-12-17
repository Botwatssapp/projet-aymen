import { formatPrice } from '@/lib/utils'
import type { AdminOrderSummary } from './adminOrderTypes'
import type { OrderStatus } from '@/types'
import { normalizeOrderStatus } from './orderMapper'

const STATUS_TO_API: Record<OrderStatus, string> = {
  pending: 'PENDING',
  payment_pending: 'PAYMENT_PENDING',
  paid: 'PAID',
  processing: 'PROCESSING',
  shipped: 'SHIPPED',
  delivered: 'DELIVERED',
  cancelled: 'CANCELLED',
  refunded: 'REFUNDED',
  payment_failed: 'PAYMENT_FAILED',
}

export function orderFilterToApiStatus(status: OrderStatus | 'all'): string | undefined {
  if (status === 'all') return undefined
  return STATUS_TO_API[status]
}

export function paymentFilterToApi(value: 'all' | 'unpaid' | 'pending' | 'paid' | 'failed' | 'refunded'): string | undefined {
  if (value === 'all') return undefined
  return value
}

export function formatAdminOrderTotal(row: AdminOrderSummary, locale = 'fr-MA'): string {
  const currency = row.currency === 'EUR' || row.currency === 'USD' ? row.currency : 'MAD'
  return formatPrice(row.grand_total, currency, locale)
}

export function formatAdminOrderDate(iso: string | null): string {
  if (!iso) return '—'
  return iso.slice(0, 10)
}

export function adminSummaryStatus(status: string): OrderStatus {
  return normalizeOrderStatus(status)
}

export function staffCanManageOrder(permissions: string[], isAdministrator: boolean): boolean {
  return isAdministrator || permissions.includes('orders.manage')
}

export function staffCanManageShipping(permissions: string[], isAdministrator: boolean): boolean {
  return isAdministrator || permissions.includes('orders.manage_shipping')
}