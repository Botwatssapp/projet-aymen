import { formatPrice } from '@/lib/utils'
import type { AdminDashboardApiResponse, AdminDashboardKpi } from './adminDashboardTypes'
import type { OrderStatus } from '@/types'
import { normalizeOrderStatus } from './orderMapper'

const KPI_ICON: AdminDashboardKpi['icon'][] = ['revenue', 'orders', 'customers', 'average']

export function mapAdminDashboardKpis(
  data: AdminDashboardApiResponse,
  locale = 'fr-MA',
): AdminDashboardKpi[] {
  const currency = (data.currency === 'EUR' || data.currency === 'USD' ? data.currency : 'MAD') as
    | 'MAD'
    | 'EUR'
    | 'USD'

  return [
    {
      key: 'revenue',
      labelKey: 'admin.totalRevenue',
      value: formatPrice(data.total_sales, currency, locale),
      icon: KPI_ICON[0],
    },
    {
      key: 'orders',
      labelKey: 'admin.totalOrders',
      value: String(data.total_orders),
      icon: KPI_ICON[1],
      hint:
        data.pending_orders > 0
          ? `${data.pending_orders} en attente`
          : undefined,
    },
    {
      key: 'customers',
      labelKey: 'admin.newCustomers',
      value: String(data.total_customers),
      icon: KPI_ICON[2],
    },
    {
      key: 'aov',
      labelKey: 'admin.avgOrderValue',
      value: formatPrice(data.average_order_value, currency, locale),
      icon: KPI_ICON[3],
    },
  ]
}

export function hasSalesTrendData(points: AdminDashboardApiResponse['sales_trend']): boolean {
  return points.some((point) => point.total > 0)
}

export function maxSalesTrendTotal(points: AdminDashboardApiResponse['sales_trend']): number {
  const max = Math.max(...points.map((p) => p.total), 0)
  return max > 0 ? max : 1
}

export function mapRecentOrderStatus(apiStatus: string): OrderStatus {
  return normalizeOrderStatus(apiStatus)
}

export function formatRecentOrderTotal(amount: number, currency: string, locale = 'fr-MA'): string {
  const code = (currency === 'EUR' || currency === 'USD' ? currency : 'MAD') as 'MAD' | 'EUR' | 'USD'
  return formatPrice(amount, code, locale)
}

export function isDashboardEmpty(data: AdminDashboardApiResponse): boolean {
  return (
    data.total_orders === 0 &&
    data.total_sales === 0 &&
    data.recent_orders.length === 0 &&
    !hasSalesTrendData(data.sales_trend)
  )
}