/** Contrats JSON tels que renvoyés par `OrderResource` / `OrderItemResource` (Laravel). */

export interface ApiOrderTotals {
  subtotal: number
  discount_total: number
  tax_total: number
  shipping_total: number
  grand_total: number
  paid_total: number
  refunded_total: number
  outstanding: number
}

export interface ApiOrderItem {
  id: number
  name: string
  sku: string | null
  variant_label: string | null
  unit_price: number
  quantity: number
  discount_total: number
  line_total: number
  product_slug?: string | null
  options?: Record<string, unknown> | null
}

export interface ApiOrderAddressSnapshot {
  first_name: string
  last_name: string
  company?: string | null
  phone?: string | null
  line1: string
  line2?: string | null
  city: string
  region?: string | null
  postal_code?: string | null
  country_code: string
}

export interface ApiOrderHistoryEntry {
  from: string | null
  to: string
  comment: string | null
  at: string | null
}

export interface ApiOrder {
  id: string
  order_number: string
  status: string
  status_label: string
  payment_status: string
  payment_status_label: string
  is_cancellable: boolean
  currency: string
  totals: ApiOrderTotals
  coupon_code: string | null
  customer: {
    email: string
    phone: string | null
    note: string | null
  }
  items_count?: number
  items?: ApiOrderItem[]
  addresses?: {
    shipping?: ApiOrderAddressSnapshot
    billing?: ApiOrderAddressSnapshot
  }
  history?: ApiOrderHistoryEntry[]
  placed_at: string | null
  paid_at: string | null
  created_at: string | null
}

export interface CreateOrderPayload {
  shipping_address_uuid: string
  billing_address_uuid?: string
  shipping_method?: string
  customer_note?: string
}

export interface ShippingQuoteOption {
  code: string
  name: string
  carrier: string
  description?: string | null
  cost: number
  min_days?: number | null
  max_days?: number | null
}