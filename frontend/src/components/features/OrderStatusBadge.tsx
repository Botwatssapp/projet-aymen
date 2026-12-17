import { useTranslation } from 'react-i18next'
import { Badge } from '@/components/ui/Badge'
import type { BadgeTone } from '@/components/ui/Badge'
import type { OrderStatus } from '@/types'

const tones: Record<OrderStatus, BadgeTone> = {
  pending: 'outline',
  payment_pending: 'info',
  paid: 'success',
  processing: 'info',
  shipped: 'gold',
  delivered: 'success',
  cancelled: 'danger',
  refunded: 'sand',
  payment_failed: 'danger',
}

interface OrderStatusBadgeProps {
  status: OrderStatus
  label?: string
}

export function OrderStatusBadge({ status, label }: OrderStatusBadgeProps) {
  const { t } = useTranslation()
  const text = label ?? t(`order.status.${status}`, { defaultValue: status })
  const tone = tones[status] ?? 'outline'
  return <Badge tone={tone}>{text}</Badge>
}

export default OrderStatusBadge
