import { apiClient, USE_MOCKS } from './client'
import {
  beginCheckoutAttempt,
  clearCheckoutAttempt,
  ensureCheckoutAttempt,
} from './checkoutIdempotency'
import { mapApiOrderToOrder } from './orderMapper'
import type { ApiOrder, CreateOrderPayload } from './orderTypes'
import { apiGet, apiGetPaginated, apiPost } from './http'
import { ApiClientError } from './errors'
import { fetchAddresses as fetchAddressesFromApi } from './addresses'
import { demoOrders, findOrderByReference } from '@/data/account'
import { orderReference, sleep } from '@/lib/utils'
import type { Address, CartLine, Order } from '@/types'

/** Réservé au mode démo (VITE_USE_MOCKS=true). */
export interface MockCheckoutPayload {
  email: string
  firstName: string
  lastName: string
  line1: string
  line2?: string
  city: string
  postalCode: string
  country: string
  phone: string
  shippingMethod: string
  paymentMethod: string
  lines: CartLine[]
  subtotal: number
  shipping: number
  taxes: number
  total: number
}

export type CreateOrderInput = CreateOrderPayload

/** @deprecated Alias démo — utiliser `MockCheckoutPayload`. */
export type CheckoutPayload = MockCheckoutPayload

export interface OrdersPage {
  items: Order[]
  meta: {
    current_page: number
    per_page: number
    total?: number
    last_page?: number
    has_more?: boolean
  }
}

async function createOrderMock(payload: MockCheckoutPayload): Promise<Order> {
  await sleep(700)
  const today = new Date().toISOString().slice(0, 10)
  return {
    id: `o-${Date.now()}`,
    reference: orderReference(),
    date: today,
    status: 'processing',
    subtotal: payload.subtotal,
    shipping: payload.shipping,
    taxes: payload.taxes,
    total: payload.total,
    paymentMethod: payload.paymentMethod,
    address: {
      id: 'a-new',
      label: 'Livraison',
      firstName: payload.firstName,
      lastName: payload.lastName,
      fullName: `${payload.firstName} ${payload.lastName}`,
      line1: payload.line1,
      line2: payload.line2,
      city: payload.city,
      postalCode: payload.postalCode,
      country: payload.country,
      countryCode: 'MA',
      phone: payload.phone,
      isDefault: true,
    },
    lines: payload.lines.map((line) => ({
      productId: line.productId,
      name: line.name,
      variantLabel: line.variantLabel,
      quantity: line.quantity,
      price: line.price,
      unitPrice: line.price,
      lineTotal: line.price * line.quantity,
      vessel: line.vessel,
      hue: line.hue,
    })),
    timeline: [
      { status: 'pending', label: 'Commande confirmée', date: today, done: true },
      { status: 'processing', label: 'Préparation', date: today, done: true },
      { status: 'shipped', label: 'Expédition', date: '—', done: false },
      { status: 'delivered', label: 'Livraison', date: '—', done: false },
    ],
  }
}

export { beginCheckoutAttempt, clearCheckoutAttempt, ensureCheckoutAttempt }

export async function createOrder(input: CreateOrderInput | MockCheckoutPayload): Promise<Order> {
  if (USE_MOCKS) {
    return createOrderMock(input as MockCheckoutPayload)
  }

  const idempotencyKey = ensureCheckoutAttempt()
  const payload = input as CreateOrderInput

  const { data } = await apiClient.post<{ success: boolean; data: ApiOrder; message?: string }>(
    '/orders',
    {
      shipping_address_uuid: payload.shipping_address_uuid,
      billing_address_uuid: payload.billing_address_uuid,
      shipping_method: payload.shipping_method,
      customer_note: payload.customer_note,
    },
    { headers: { 'Idempotency-Key': idempotencyKey } },
  )

  if (!data?.success || !data.data) {
    throw new ApiClientError(data?.message ?? 'order-create-failed', 500)
  }

  clearCheckoutAttempt()
  return mapApiOrderToOrder(data.data)
}

export async function fetchOrdersPage(page = 1, perPage = 15): Promise<OrdersPage> {
  if (USE_MOCKS) {
    await sleep(200)
    return {
      items: demoOrders,
      meta: { current_page: 1, per_page: perPage, total: demoOrders.length, last_page: 1 },
    }
  }

  const { items, meta } = await apiGetPaginated<ApiOrder>('/orders', {
    params: { page, per_page: perPage },
  })

  return {
    items: items.map(mapApiOrderToOrder),
    meta,
  }
}

export async function fetchOrders(): Promise<Order[]> {
  const page = await fetchOrdersPage(1, 50)
  return page.items
}

export async function fetchOrder(uuidOrReference: string): Promise<Order> {
  if (USE_MOCKS) {
    await sleep(220)
    const order =
      findOrderByReference(uuidOrReference) ??
      demoOrders.find((entry) => entry.id === uuidOrReference)
    if (!order) throw new ApiClientError('order-not-found', 404, { code: 'ORDER_NOT_FOUND' })
    return order
  }

  const api = await apiGet<ApiOrder>(`/orders/${encodeURIComponent(uuidOrReference)}`)
  return mapApiOrderToOrder(api)
}

export async function cancelOrder(uuid: string, reason?: string): Promise<Order> {
  if (USE_MOCKS) {
    await sleep(240)
    const order = demoOrders.find((entry) => entry.id === uuid || entry.reference === uuid)
    if (!order) throw new ApiClientError('order-not-found', 404)
    return { ...order, status: 'cancelled', isCancellable: false }
  }

  const api = await apiPost<ApiOrder>(`/orders/${encodeURIComponent(uuid)}/cancel`, {
    reason: reason?.trim() || undefined,
  })
  return mapApiOrderToOrder(api)
}

export async function fetchAddresses(): Promise<Address[]> {
  return fetchAddressesFromApi()
}