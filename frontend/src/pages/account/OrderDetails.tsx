import { useState } from 'react'
import { Link, useParams } from 'react-router-dom'
import { useTranslation } from 'react-i18next'
import { FiArrowLeft } from 'react-icons/fi'
import { ApiClientError } from '@/api/errors'
import { USE_MOCKS } from '@/api/client'
import { Button } from '@/components/ui/Button'
import { Card, CardHeader } from '@/components/ui/Card'
import { EmptyState, LoadingSpinner } from '@/components/ui/Feedback'
import { Price } from '@/components/ui/Price'
import { ProductImage } from '@/components/ui/ProductImage'
import { OrderStatusBadge } from '@/components/features/OrderStatusBadge'
import { PaymentStatusBadge } from '@/components/features/PaymentStatusBadge'
import { OrderTimeline } from '@/components/features/OrderTimeline'
import { createReturnRequest } from '@/api/returns'
import { useCancelOrder, useOrder } from '@/hooks/useOrders'
import { useFormatters } from '@/hooks/useUi'
import { useUiStore } from '@/store/ui'

export function OrderDetails() {
  const { reference } = useParams<{ reference: string }>()
  const { t } = useTranslation()
  const { price, date } = useFormatters()
  const pushToast = useUiStore((state) => state.pushToast)

  const { data: order, isLoading, isError } = useOrder(reference)
  const cancelOrder = useCancelOrder()
  const [confirmCancel, setConfirmCancel] = useState(false)
  const [returnReason, setReturnReason] = useState('')
  const [returnPending, setReturnPending] = useState(false)

  if (isLoading) return <LoadingSpinner />

  if (isError || !order) {
    return (
      <EmptyState
        title={t('order.notFound')}
        action={
          <Link to="/compte/commandes" className="text-sm text-amber hover:text-gold">
            {t('account.orders')}
          </Link>
        }
      />
    )
  }

  const handleCancel = () => {
    if (!confirmCancel) {
      setConfirmCancel(true)
      return
    }

    cancelOrder.mutate(
      { uuid: order.id, reason: t('order.cancelReasonCustomer') },
      {
        onSuccess: () => {
          pushToast({ tone: 'success', title: t('order.cancelSuccess') })
          setConfirmCancel(false)
        },
        onError: (error) => {
          setConfirmCancel(false)
          const message =
            error instanceof ApiClientError ? error.message : t('errors.serverTitle')
          pushToast({ tone: 'error', title: message })
        },
      },
    )
  }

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
          {!USE_MOCKS && (
            <Link to="/compte/retours" className="mt-2 inline-block text-xs text-amber hover:text-gold">
              {t('returns.historyTitle', { defaultValue: 'Mes retours' })}
            </Link>
          )}
        </div>
        <div className="flex flex-wrap items-center gap-3">
          <OrderStatusBadge status={order.status} label={order.statusLabel} />
          {order.paymentStatus && (
            <PaymentStatusBadge status={order.paymentStatus} label={order.paymentStatusLabel} />
          )}
        </div>
      </header>

      {!USE_MOCKS && order.status === 'delivered' && (
        <Card className="border-line bg-white p-5">
          <CardHeader title={t('returns.requestTitle', { defaultValue: 'Demande de retour' })} />
          <p className="text-sm text-muted">
            {t('returns.fullOrderHint', {
              defaultValue:
                'Seul un retour couvrant la commande en totalité peut ouvrir droit à un remboursement intégral (7 jours après livraison).',
            })}
          </p>
          <textarea
            value={returnReason}
            onChange={(e) => setReturnReason(e.target.value)}
            rows={4}
            className="mt-3 w-full rounded-md border border-line px-3 py-2 text-sm outline-none focus:border-gold"
            placeholder={t('returns.reasonPlaceholder', { defaultValue: 'Motif obligatoire (10 caractères min.)' })}
          />
          <Button
            className="mt-4"
            size="sm"
            loading={returnPending}
            disabled={returnReason.trim().length < 10}
            onClick={() => {
              setReturnPending(true)
              void createReturnRequest(order.id, { reason: returnReason.trim() })
                .then(() => {
                  pushToast({
                    tone: 'success',
                    title: t('returns.requestSent', { defaultValue: 'Demande envoyée' }),
                  })
                  setReturnReason('')
                })
                .catch((error) => {
                  const message =
                    error instanceof ApiClientError ? error.message : t('errors.serverTitle')
                  pushToast({ tone: 'error', title: message })
                })
                .finally(() => setReturnPending(false))
            }}
          >
            {t('returns.submit', { defaultValue: 'Envoyer la demande' })}
          </Button>
        </Card>
      )}

      {!USE_MOCKS && order.isCancellable && (
        <Card className="border-amber/30 bg-sand/20 p-5">
          <p className="text-sm text-dark-brown">{t('order.cancelExplain')}</p>
          <div className="mt-4 flex flex-wrap gap-3">
            <Button
              variant={confirmCancel ? 'primary' : 'outline'}
              size="sm"
              loading={cancelOrder.isPending}
              onClick={handleCancel}
            >
              {confirmCancel ? t('order.cancelConfirmCta') : t('order.cancelCta')}
            </Button>
            {confirmCancel && (
              <Button variant="ghost" size="sm" onClick={() => setConfirmCancel(false)}>
                {t('common.back')}
              </Button>
            )}
          </div>
        </Card>
      )}

      <div className="grid gap-6 lg:grid-cols-[1.5fr_1fr]">
        <Card>
          <CardHeader title={t('checkout.orderSummary')} />
          <ul className="space-y-4">
            {order.lines.map((line) => (
              <li key={line.id ?? `${line.productId}-${line.variantLabel}`} className="flex items-center gap-4">
                <span className="h-16 w-14 shrink-0 overflow-hidden rounded-md bg-sand">
                  <ProductImage vessel={line.vessel} hue={line.hue} showLabel={false} />
                </span>
                <span className="flex-1">
                  <span className="block font-display text-sm">{line.name}</span>
                  <span className="block text-[10px] uppercase tracking-[0.14em] text-muted">
                    {line.variantLabel} · ×{line.quantity}
                  </span>
                </span>
                <Price amount={line.lineTotal ?? line.price * line.quantity} size="sm" />
              </li>
            ))}
          </ul>

          <dl className="mt-6 space-y-3 border-t border-line pt-5 text-sm">
            <div className="flex justify-between">
              <dt className="text-muted">{t('common.subtotal')}</dt>
              <dd>{price(order.subtotal)}</dd>
            </div>
            {(order.discount ?? 0) > 0 && (
              <div className="flex justify-between text-amber">
                <dt>{t('common.discount')}</dt>
                <dd>-{price(order.discount ?? 0)}</dd>
              </div>
            )}
            <div className="flex justify-between">
              <dt className="text-muted">{t('common.shipping')}</dt>
              <dd>{order.shipping === 0 ? t('common.free') : price(order.shipping)}</dd>
            </div>
            {order.taxes > 0 && (
              <div className="flex justify-between">
                <dt className="text-muted">{t('common.taxes')}</dt>
                <dd>{price(order.taxes)}</dd>
              </div>
            )}
            <div className="flex justify-between border-t border-line pt-3 font-medium text-dark-brown">
              <dt>{t('common.total')}</dt>
              <dd>{price(order.total)}</dd>
            </div>
          </dl>

          {order.customerNote && (
            <p className="mt-4 rounded-md bg-sand/40 p-4 text-sm text-muted">
              <span className="text-[10px] uppercase tracking-[0.14em]">{t('checkout.customerNoteLabel')}</span>
              <span className="mt-1 block text-dark-brown">{order.customerNote}</span>
            </p>
          )}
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
            {order.paymentStatus === 'unpaid' && !USE_MOCKS && (
              <p className="mt-4 border-t border-line pt-4 text-xs text-muted">{t('checkout.paymentPendingNotice')}</p>
            )}
            {USE_MOCKS && order.paymentMethod && (
              <p className="mt-4 border-t border-line pt-4 text-xs text-muted">
                {t('checkout.paymentMethod')} — {order.paymentMethod}
              </p>
            )}
          </Card>
        </div>
      </div>

    </div>
  )
}

export default OrderDetails