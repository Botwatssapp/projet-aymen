import type { ApiOrder } from './orderTypes'

export interface AdminOrderSummary {
  id: string
  order_number: string
  status: string
  status_label: string
  payment_status: string
  payment_status_label: string
  currency: string
  grand_total: number
  placed_at: string | null
  customer_name: string | null
  customer_email: string
  line_preview?: string | null
  items_count?: number
}

export interface ApiShipment {
  id: string
  carrier: string | null
  status: string
  tracking_number: string | null
  tracking_url: string | null
  shipped_at: string | null
  estimated_delivery_at: string | null
}

export interface AdminOrderDetail extends ApiOrder {
  allowed_admin_transitions?: string[]
  shipments?: ApiShipment[]
}

export interface AdminOrderListParams {
  page?: number
  per_page?: number
  q?: string
  status?: string
  payment_status?: string
  placed_from?: string
  placed_to?: string
  sort?: string
  direction?: 'asc' | 'desc'
}