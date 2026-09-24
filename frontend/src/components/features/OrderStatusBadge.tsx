import { useTranslation } from 'react-i18next'
import { Badge } from '@/components/ui/Badge'
import type { BadgeTone } from '@/components/ui/Badge'
import type { OrderStatus } from '@/types'

const tones: Record<OrderStatus, BadgeTone> = {
  pending: 'outline',
  processing: 'info',
  shipped: 'gold',
  delivered: 'success',
  cancelled: 'danger',
  refunded: 'sand',
}

export function OrderStatusBadge({ status }: { status: OrderStatus }) {
  const { t } = useTranslation()
  return <Badge tone={tones[status]}>{t(`order.status.${status}`)}</Badge>
}

export default OrderStatusBadge
