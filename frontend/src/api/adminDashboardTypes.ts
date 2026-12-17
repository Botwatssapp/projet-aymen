export interface AdminDashboardSalesTrendPoint {
  date: string
  label: string
  total: number
  currency: string
}

export interface AdminDashboardRecentOrder {
  order_number: string
  status: string
  grand_total: number
  currency: string
  placed_at: string | null
  items_count: number
  line_preview: string
}

export interface AdminDashboardApiResponse {
  total_orders: number
  pending_orders: number
  total_customers: number
  published_products: number
  total_sales: number
  currency: string
  paid_orders_count: number
  average_order_value: number
  sales_trend: AdminDashboardSalesTrendPoint[]
  recent_orders: AdminDashboardRecentOrder[]
}

export interface AdminDashboardKpi {
  key: string
  labelKey: string
  value: string
  icon: 'revenue' | 'orders' | 'customers' | 'average'
  hint?: string
}