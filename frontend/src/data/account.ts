import type { Address, Order, OrderLine, User } from '@/types'

function withLineSnapshots(lines: Omit<OrderLine, 'unitPrice' | 'lineTotal'>[]): OrderLine[] {
  return lines.map((line) => ({
    ...line,
    unitPrice: line.price,
    lineTotal: line.price * line.quantity,
  }))
}

export const demoUser: User = {
  id: 'u-001',
  firstName: 'Julian',
  lastName: 'Al-Fayed',
  email: 'julian@rituals.com',
  phone: '+212 6 12 34 56 78',
  loyaltyPoints: 1420,
  tier: 'Golden Amber Elite',
  createdAt: '2023-03-11',
  role: 'customer',
}

export const demoAdmin: User = {
  id: 'u-999',
  firstName: 'Julianna',
  lastName: 'Doukkali',
  email: 'admin@aurous.ma',
  loyaltyPoints: 0,
  tier: 'Operations Manager',
  createdAt: '2022-01-05',
  role: 'admin',
}

export const demoAddresses: Address[] = [
  {
    id: 'a-1',
    label: 'Home Sanctuary',
    firstName: 'Julian',
    lastName: 'Al-Fayed',
    fullName: 'Julian Al-Fayed',
    line1: '1248 Desert Bloom Ave.',
    line2: 'Villa 6',
    city: 'Marrakech',
    postalCode: '40000',
    country: 'Maroc',
    countryCode: 'MA',
    phone: '+212 6 12 34 56 78',
    isDefault: true,
  },
  {
    id: 'a-2',
    label: 'Atelier',
    firstName: 'Julian',
    lastName: 'Al-Fayed',
    fullName: 'Julian Al-Fayed',
    line1: '42 Rue de la Liberté',
    city: 'Guéliz, Marrakech',
    postalCode: '40020',
    country: 'Maroc',
    countryCode: 'MA',
    phone: '+212 5 24 43 21 10',
    isDefault: false,
  },
]

export const demoOrders: Order[] = [
  {
    id: 'o-1',
    reference: 'AUR-98231',
    date: '2025-02-12',
    status: 'shipped',
    subtotal: 2050,
    shipping: 0,
    taxes: 164,
    total: 2214,
    paymentMethod: 'Carte •••• 4242',
    address: demoAddresses[0],
    trackingNumber: 'MA-7741-0092-XT',
    carrier: 'Aurous Express',
    lines: withLineSnapshots([
      {
        productId: 'p-001',
        name: 'L’Or du Maroc — Argan Pur',
        variantLabel: '50 ml',
        quantity: 1,
        price: 850,
        vessel: 'dropper',
        hue: 38,
      },
      {
        productId: 'p-002',
        name: 'Élixir Or Pur',
        variantLabel: '30 ml',
        quantity: 1,
        price: 1200,
        vessel: 'bottle',
        hue: 34,
      },
    ]),
    timeline: [
      { status: 'confirmed', label: 'Commande confirmée', date: '2025-02-12', done: true },
      { status: 'processing', label: 'Préparation à Marrakech', date: '2025-02-13', done: true },
      { status: 'shipped', label: 'Expédiée', date: '2025-02-14', done: true },
      { status: 'delivered', label: 'Livraison estimée', date: '2025-02-18', done: false },
    ],
  },
  {
    id: 'o-2',
    reference: 'AUR-97442',
    date: '2024-12-28',
    status: 'delivered',
    subtotal: 1180,
    shipping: 0,
    taxes: 94,
    total: 1274,
    paymentMethod: 'Paiement à la livraison',
    address: demoAddresses[0],
    trackingNumber: 'MA-7714-8830-QP',
    carrier: 'Aurous Express',
    lines: withLineSnapshots([
      {
        productId: 'p-009',
        name: 'Sérum Soie Liquide',
        variantLabel: '50 ml',
        quantity: 1,
        price: 660,
        vessel: 'dropper',
        hue: 36,
      },
      {
        productId: 'p-005',
        name: 'Masque d’Argile Sahara',
        variantLabel: '100 g',
        quantity: 1,
        price: 700,
        vessel: 'jar',
        hue: 26,
      },
    ]),
    timeline: [
      { status: 'confirmed', label: 'Commande confirmée', date: '2024-12-28', done: true },
      { status: 'processing', label: 'Préparation à Marrakech', date: '2024-12-29', done: true },
      { status: 'shipped', label: 'Expédiée', date: '2024-12-30', done: true },
      { status: 'delivered', label: 'Livrée', date: '2025-01-03', done: true },
    ],
  },
  {
    id: 'o-3',
    reference: 'AUR-96119',
    date: '2024-10-05',
    status: 'processing',
    subtotal: 2150,
    shipping: 49,
    taxes: 172,
    total: 2371,
    paymentMethod: 'Carte •••• 1881',
    address: demoAddresses[1],
    lines: withLineSnapshots([
      {
        productId: 'p-011',
        name: 'Le Trio du Souss',
        variantLabel: 'Coffret',
        quantity: 1,
        price: 2150,
        vessel: 'set',
        hue: 42,
      },
    ]),
    timeline: [
      { status: 'confirmed', label: 'Commande confirmée', date: '2024-10-05', done: true },
      { status: 'processing', label: 'Préparation à Marrakech', date: '2024-10-06', done: true },
      { status: 'shipped', label: 'Expédition', date: '—', done: false },
      { status: 'delivered', label: 'Livraison', date: '—', done: false },
    ],
  },
]

export function findOrderByReference(reference: string): Order | undefined {
  const normalised = reference.trim().toUpperCase()
  return demoOrders.find((order) => order.reference.toUpperCase() === normalised)
}
