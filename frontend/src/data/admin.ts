import type { OrderStatus, VesselKind } from '@/types'

export interface AdminKpi {
  key: string
  labelKey: string
  value: string
  delta: number
  icon: 'revenue' | 'orders' | 'customers' | 'average'
}

export const adminKpis: AdminKpi[] = [
  { key: 'revenue', labelKey: 'admin.totalRevenue', value: '428 500 MAD', delta: 12.5, icon: 'revenue' },
  { key: 'orders', labelKey: 'admin.totalOrders', value: '1 204', delta: 8.2, icon: 'orders' },
  { key: 'customers', labelKey: 'admin.newCustomers', value: '458', delta: 24, icon: 'customers' },
  { key: 'aov', labelKey: 'admin.avgOrderValue', value: '942 MAD', delta: -2.1, icon: 'average' },
]

export interface SalesPoint {
  label: string
  current: number
  previous: number
}

export const salesSeries: SalesPoint[] = [
  { label: 'LUN', current: 42, previous: 62 },
  { label: 'MAR', current: 68, previous: 74 },
  { label: 'MER', current: 55, previous: 70 },
  { label: 'JEU', current: 61, previous: 96 },
  { label: 'VEN', current: 47, previous: 58 },
  { label: 'SAM', current: 84, previous: 92 },
  { label: 'DIM', current: 79, previous: 88 },
]

export interface TopRitual {
  id: string
  name: string
  sales: number
  revenue: string
  vessel: VesselKind
  hue: number
}

export const topRituals: TopRitual[] = [
  { id: 'p-001', name: 'L’Or du Maroc', sales: 342, revenue: '124 000 MAD', vessel: 'dropper', hue: 38 },
  { id: 'p-007', name: 'Beurre Or Solaire', sales: 215, revenue: '82 500 MAD', vessel: 'jar', hue: 32 },
  { id: 'p-004', name: 'Sérum Éclat Radiance', sales: 189, revenue: '79 000 MAD', vessel: 'dropper', hue: 44 },
]

export interface AdminOrderRow {
  reference: string
  customer: string
  product: string
  status: OrderStatus
  total: string
  date: string
}

export const adminOrders: AdminOrderRow[] = [
  {
    reference: 'AUR-1082',
    customer: 'Sarah Jenkins',
    product: 'Élixir Or Pur',
    status: 'shipped',
    total: '1 200 MAD',
    date: '2025-02-14',
  },
  {
    reference: 'AUR-1081',
    customer: 'Michael Chen',
    product: 'Beurre Corps Or Solaire',
    status: 'processing',
    total: '850 MAD',
    date: '2025-02-14',
  },
  {
    reference: 'AUR-1080',
    customer: 'Amara Okafor',
    product: 'Sérum Éclat Radiance',
    status: 'shipped',
    total: '650 MAD',
    date: '2025-02-13',
  },
  {
    reference: 'AUR-1079',
    customer: 'Nadia Belkacem',
    product: 'Le Trio du Souss',
    status: 'delivered',
    total: '2 150 MAD',
    date: '2025-02-12',
  },
  {
    reference: 'AUR-1078',
    customer: 'Tomás Ferreira',
    product: 'Savon Noir Beldi',
    status: 'pending',
    total: '250 MAD',
    date: '2025-02-12',
  },
  {
    reference: 'AUR-1077',
    customer: 'Claire Dubois',
    product: 'Sérum Soie Liquide',
    status: 'cancelled',
    total: '660 MAD',
    date: '2025-02-11',
  },
]

export interface StockRow {
  name: string
  left: number
  capacity: number
}

export const stockRows: StockRow[] = [
  { name: 'L’Or du Maroc (50 ml)', left: 12, capacity: 120 },
  { name: 'Baume de Nuit Atlas', left: 28, capacity: 90 },
  { name: 'Savon Noir Beldi', left: 45, capacity: 150 },
  { name: 'Le Trio du Souss', left: 14, capacity: 60 },
]
