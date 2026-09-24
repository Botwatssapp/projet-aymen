import { apiClient, USE_MOCKS } from './client'
import { demoAddresses, demoOrders, findOrderByReference } from '@/data/account'
import { orderReference, sleep } from '@/lib/utils'
import type { Address, CartLine, Order } from '@/types'

export interface CheckoutPayload {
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

export async function fetchOrders(): Promise<Order[]> {
  if (USE_MOCKS) {
    await sleep(200)
    return demoOrders
  }
  const { data } = await apiClient.get<Order[]>('/orders')
  return data
}

export async function fetchOrder(reference: string): Promise<Order> {
  if (USE_MOCKS) {
    await sleep(220)
    const order = findOrderByReference(reference)
    if (!order) throw new Error('order-not-found')
    return order
  }
  const { data } = await apiClient.get<Order>(`/orders/${reference}`)
  return data
}

export async function createOrder(payload: CheckoutPayload): Promise<Order> {
  if (USE_MOCKS) {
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
        fullName: `${payload.firstName} ${payload.lastName}`,
        line1: payload.line1,
        line2: payload.line2,
        city: payload.city,
        postalCode: payload.postalCode,
        country: payload.country,
        phone: payload.phone,
        isDefault: true,
      },
      lines: payload.lines.map((line) => ({
        productId: line.productId,
        name: line.name,
        variantLabel: line.variantLabel,
        quantity: line.quantity,
        price: line.price,
        vessel: line.vessel,
        hue: line.hue,
      })),
      timeline: [
        { status: 'confirmed', label: 'Commande confirmée', date: today, done: true },
        { status: 'processing', label: 'Préparation à Marrakech', date: today, done: true },
        { status: 'shipped', label: 'Expédition', date: '—', done: false },
        { status: 'delivered', label: 'Livraison', date: '—', done: false },
      ],
    }
  }
  const { data } = await apiClient.post<Order>('/orders', payload)
  return data
}

export async function fetchAddresses(): Promise<Address[]> {
  if (USE_MOCKS) {
    await sleep(160)
    return demoAddresses
  }
  const { data } = await apiClient.get<Address[]>('/addresses')
  return data
}
