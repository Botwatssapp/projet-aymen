import { COUNTRY_LABELS } from './addresses'
import { hueForSlug, vesselForSlug } from './productMapper'
import type { ApiOrder, ApiOrderAddressSnapshot, ApiOrderHistoryEntry, ApiOrderItem } from './orderTypes'
import type { Address, Order, OrderEvent, OrderLine, OrderStatus, PaymentStatusKey } from '@/types'

const STATUS_MAP: Record<string, OrderStatus> = {
  PENDING: 'pending',
  PAYMENT_PENDING: 'payment_pending',
  PAID: 'paid',
  PROCESSING: 'processing',
  SHIPPED: 'shipped',
  DELIVERED: 'delivered',
  CANCELLED: 'cancelled',
  REFUNDED: 'refunded',
  PAYMENT_FAILED: 'payment_failed',
}

export function normalizeOrderStatus(apiStatus: string): OrderStatus {
  const key = apiStatus.toUpperCase()
  return STATUS_MAP[key] ?? 'pending'
}

export function normalizePaymentStatus(value: string): PaymentStatusKey {
  const allowed: PaymentStatusKey[] = ['unpaid', 'pending', 'paid', 'failed', 'refunded']
  return allowed.includes(value as PaymentStatusKey) ? (value as PaymentStatusKey) : 'unpaid'
}

function mapAddressSnapshot(snapshot: ApiOrderAddressSnapshot): Address {
  const firstName = snapshot.first_name
  const lastName = snapshot.last_name

  return {
    id: 'snapshot',
    label: 'Livraison',
    firstName,
    lastName,
    fullName: `${firstName} ${lastName}`.trim(),
    line1: snapshot.line1,
    line2: snapshot.line2 ?? undefined,
    city: snapshot.city,
    region: snapshot.region ?? undefined,
    postalCode: snapshot.postal_code ?? '',
    country: COUNTRY_LABELS[snapshot.country_code] ?? snapshot.country_code,
    countryCode: snapshot.country_code,
    phone: snapshot.phone ?? '',
    isDefault: false,
    company: snapshot.company ?? undefined,
  }
}

function mapOrderLine(item: ApiOrderItem): OrderLine {
  const slug = item.product_slug ?? item.sku ?? String(item.id)

  return {
    id: String(item.id),
    productId: slug,
    productSlug: item.product_slug ?? undefined,
    name: item.name,
    variantLabel: item.variant_label ?? '',
    quantity: item.quantity,
    unitPrice: item.unit_price,
    lineTotal: item.line_total,
    price: item.unit_price,
    vessel: vesselForSlug(slug),
    hue: hueForSlug(slug),
    sku: item.sku ?? undefined,
  }
}

function historyToTimeline(history: ApiOrderHistoryEntry[] | undefined, statusLabel: string): OrderEvent[] {
  if (!history?.length) {
    return [{ status: 'pending', label: statusLabel, date: '—', done: true }]
  }

  return history.map((entry) => ({
    status: normalizeOrderStatus(entry.to),
    label: entry.comment?.trim() || entry.to,
    date: entry.at ? entry.at.slice(0, 10) : '—',
    done: true,
  }))
}

export function mapApiOrderToOrder(api: ApiOrder): Order {
  const shipping = api.addresses?.shipping
  const address = shipping ? mapAddressSnapshot(shipping) : mapAddressSnapshot({
    first_name: '—',
    last_name: '',
    line1: '—',
    city: '—',
    country_code: 'MA',
  })

  const lines = (api.items ?? []).map(mapOrderLine)
  const date = (api.placed_at ?? api.created_at ?? new Date().toISOString()).slice(0, 10)

  return {
    id: api.id,
    reference: api.order_number,
    date,
    status: normalizeOrderStatus(api.status),
    statusLabel: api.status_label,
    paymentStatus: normalizePaymentStatus(api.payment_status),
    paymentStatusLabel: api.payment_status_label,
    isCancellable: api.is_cancellable,
    lines,
    subtotal: api.totals.subtotal,
    discount: api.totals.discount_total,
    shipping: api.totals.shipping_total,
    taxes: api.totals.tax_total,
    total: api.totals.grand_total,
    currency: api.currency,
    couponCode: api.coupon_code,
    customerNote: api.customer.note,
    address,
    paymentMethod: '',
    timeline: historyToTimeline(api.history, api.status_label),
  }
}