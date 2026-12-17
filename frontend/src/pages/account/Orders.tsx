import { useState } from 'react'
import { Link } from 'react-router-dom'
import { useTranslation } from 'react-i18next'
import { FiChevronRight, FiPackage } from 'react-icons/fi'
import { Card } from '@/components/ui/Card'
import { EmptyState, ErrorState, LoadingSpinner } from '@/components/ui/Feedback'
import { Price } from '@/components/ui/Price'
import { ProductImage } from '@/components/ui/ProductImage'
import { OrderStatusBadge } from '@/components/features/OrderStatusBadge'
import { PaymentStatusBadge } from '@/components/features/PaymentStatusBadge'
import { useOrders } from '@/hooks/useOrders'
import { useFormatters } from '@/hooks/useUi'
import { Button } from '@/components/ui/Button'

export function Orders() {
  const { t } = useTranslation()
  const { shortDate } = useFormatters()
  const [page, setPage] = useState(1)
  const { data, isLoading, isError, refetch, isFetching } = useOrders(page)

  const orders = data?.items ?? []
  const meta = data?.meta

  return (
    <div className="space-y-6">
      <header>
        <h1 className="font-display text-3xl">{t('account.orders')}</h1>
        <p className="mt-1.5 text-sm text-muted">{t('account.recentOrders')}</p>
      </header>

      {isLoading ? (
        <LoadingSpinner />
      ) : isError ? (
        <ErrorState onRetry={() => void refetch()} />
      ) : orders.length === 0 ? (
        <EmptyState title={t('account.noOrders')} icon={<FiPackage size={22} aria-hidden="true" />} />
      ) : (
        <>
          <div className="space-y-4">
            {orders.map((order) => (
              <Card key={order.id} hoverable className="p-5">
                <div className="flex flex-wrap items-center justify-between gap-4 border-b border-line pb-4">
                  <div>
                    <p className="font-display text-lg">#{order.reference}</p>
                    <p className="mt-0.5 text-xs text-muted">{shortDate(order.date)}</p>
                  </div>
                  <div className="flex flex-wrap items-center gap-3">
                    <OrderStatusBadge status={order.status} label={order.statusLabel} />
                    {order.paymentStatus && (
                      <PaymentStatusBadge
                        status={order.paymentStatus}
                        label={order.paymentStatusLabel}
                      />
                    )}
                    <Price amount={order.total} />
                    <Link
                      to={`/compte/commandes/${order.id}`}
                      className="flex items-center gap-1.5 text-[11px] uppercase tracking-[0.14em] text-amber transition-colors hover:text-gold"
                    >
                      {t('common.viewDetails')}
                      <FiChevronRight aria-hidden="true" size={13} className="rtl:rotate-180" />
                    </Link>
                  </div>
                </div>

                <ul className="mt-4 flex flex-wrap gap-4">
                  {order.lines.map((line) => (
                    <li key={line.id ?? `${order.id}-${line.productId}`} className="flex items-center gap-3">
                      <span className="h-14 w-12 shrink-0 overflow-hidden rounded-md bg-sand">
                        <ProductImage vessel={line.vessel} hue={line.hue} showLabel={false} />
                      </span>
                      <span>
                        <span className="block text-sm text-dark-brown">{line.name}</span>
                        <span className="block text-[10px] uppercase tracking-[0.14em] text-muted">
                          {line.variantLabel} · ×{line.quantity}
                        </span>
                      </span>
                    </li>
                  ))}
                </ul>
              </Card>
            ))}
          </div>

          {meta && (meta.last_page ?? 1) > 1 && (
            <div className="flex items-center justify-center gap-4 pt-2">
              <Button
                variant="outline"
                size="sm"
                disabled={page <= 1 || isFetching}
                onClick={() => setPage((current) => Math.max(1, current - 1))}
              >
                {t('common.previous')}
              </Button>
              <span className="text-xs text-muted">
                {t('order.pageIndicator', {
                  current: meta.current_page,
                  total: meta.last_page ?? meta.current_page,
                })}
              </span>
              <Button
                variant="outline"
                size="sm"
                disabled={page >= (meta.last_page ?? 1) || isFetching}
                onClick={() => setPage((current) => current + 1)}
              >
                {t('common.next')}
              </Button>
            </div>
          )}
        </>
      )}
    </div>
  )
}

export default Orders