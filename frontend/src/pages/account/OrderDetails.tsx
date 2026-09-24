import { Link, useParams } from 'react-router-dom'
import { useTranslation } from 'react-i18next'
import { FiArrowLeft } from 'react-icons/fi'
import { Card, CardHeader } from '@/components/ui/Card'
import { EmptyState, LoadingSpinner } from '@/components/ui/Feedback'
import { Price } from '@/components/ui/Price'
import { ProductImage } from '@/components/ui/ProductImage'
import { OrderStatusBadge } from '@/components/features/OrderStatusBadge'
import { OrderTimeline } from '@/components/features/OrderTimeline'
import { useOrder } from '@/hooks/useOrders'
import { useFormatters } from '@/hooks/useUi'

export function OrderDetails() {
  const { reference } = useParams<{ reference: string }>()
  const { t } = useTranslation()
  const { price, date } = useFormatters()
  const { data: order, isLoading, isError } = useOrder(reference)

  if (isLoading) return <LoadingSpinner />
  if (isError || !order) return <EmptyState title={t('order.notFound')} />

  return (
    <div className="space-y-6">
      <Link
        to="/compte/commandes"
        className="inline-flex items-center gap-2 text-xs uppercase tracking-[0.14em] text-muted transition-colors hover:text-amber"
      >
        <FiArrowLeft aria-hidden="true" className="rtl:rotate-180" />
        {t('account.orders')}
      </Link>

      <header className="flex flex-wrap items-center justify-between gap-4">
        <div>
          <h1 className="font-display text-3xl">#{order.reference}</h1>
          <p className="mt-1.5 text-sm text-muted">{date(order.date)}</p>
        </div>
        <OrderStatusBadge status={order.status} />
      </header>

      <div className="grid gap-6 lg:grid-cols-[1.5fr_1fr]">
        <Card>
          <CardHeader title={t('checkout.orderSummary')} />
          <ul className="space-y-4">
            {order.lines.map((line) => (
              <li key={line.productId} className="flex items-center gap-4">
                <span className="h-16 w-14 shrink-0 overflow-hidden rounded-md bg-sand">
                  <ProductImage vessel={line.vessel} hue={line.hue} showLabel={false} />
                </span>
                <span className="flex-1">
                  <span className="block font-display text-sm">{line.name}</span>
                  <span className="block text-[10px] uppercase tracking-[0.14em] text-muted">
                    {line.variantLabel} · ×{line.quantity}
                  </span>
                </span>
                <Price amount={line.price * line.quantity} size="sm" />
              </li>
            ))}
          </ul>

          <dl className="mt-6 space-y-3 border-t border-line pt-5 text-sm">
            <div className="flex justify-between">
              <dt className="text-muted">{t('common.subtotal')}</dt>
              <dd>{price(order.subtotal)}</dd>
            </div>
            <div className="flex justify-between">
              <dt className="text-muted">{t('common.shipping')}</dt>
              <dd>{order.shipping === 0 ? t('common.free') : price(order.shipping)}</dd>
            </div>
            <div className="flex justify-between">
              <dt className="text-muted">{t('common.taxes')}</dt>
              <dd>{price(order.taxes)}</dd>
            </div>
            <div className="flex justify-between border-t border-line pt-3 font-medium text-dark-brown">
              <dt>{t('common.total')}</dt>
              <dd>{price(order.total)}</dd>
            </div>
          </dl>
        </Card>

        <div className="space-y-6">
          <Card>
            <CardHeader title={t('order.trackingTitle')} />
            {order.trackingNumber && (
              <p className="mb-4 text-xs text-muted">
                {order.carrier} · <span className="text-amber">{order.trackingNumber}</span>
              </p>
            )}
            <OrderTimeline events={order.timeline} />
          </Card>

          <Card>
            <CardHeader title={t('checkout.shippingAddress')} />
            <address className="space-y-0.5 text-sm not-italic text-muted">
              <p className="text-dark-brown">{order.address.fullName}</p>
              <p>{order.address.line1}</p>
              {order.address.line2 && <p>{order.address.line2}</p>}
              <p>
                {order.address.postalCode} {order.address.city}
              </p>
              <p>{order.address.country}</p>
            </address>
            <p className="mt-4 border-t border-line pt-4 text-xs text-muted">
              {t('checkout.paymentMethod')} — {order.paymentMethod}
            </p>
          </Card>
        </div>
      </div>
    </div>
  )
}

export default OrderDetails
