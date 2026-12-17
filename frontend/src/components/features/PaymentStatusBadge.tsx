import { useTranslation } from 'react-i18next'
import { Badge } from '@/components/ui/Badge'
import type { BadgeTone } from '@/components/ui/Badge'
import type { PaymentStatusKey } from '@/types'

const tones: Record<PaymentStatusKey, BadgeTone> = {
  unpaid: 'outline',
  pending: 'info',
  paid: 'success',
  failed: 'danger',
  refunded: 'sand',
}

interface PaymentStatusBadgeProps {
  status: PaymentStatusKey
  label?: string
}

export function PaymentStatusBadge({ status, label }: PaymentStatusBadgeProps) {
  const { t } = useTranslation()
  const text = label ?? t(`order.paymentStatus.${status}`)
  return <Badge tone={tones[status]}>{text}</Badge>
}

export default PaymentStatusBadge