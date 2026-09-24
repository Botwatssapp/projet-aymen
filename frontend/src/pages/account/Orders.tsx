import { Link } from 'react-router-dom'
import { useTranslation } from 'react-i18next'
import { FiChevronRight, FiPackage } from 'react-icons/fi'
import { Card } from '@/components/ui/Card'
import { EmptyState, LoadingSpinner } from '@/components/ui/Feedback'
import { Price } from '@/components/ui/Price'
import { ProductImage } from '@/components/ui/ProductImage'
import { OrderStatusBadge } from '@/components/features/OrderStatusBadge'
import { useOrders } from '@/hooks/useOrders'
import { useFormatters } from '@/hooks/useUi'

export function Orders() {
  const { t } = useTranslation()
  const { shortDate } = useFormatters()
  const { data, isLoading } = useOrders()

  return (
    <div className="space-y-6">
      <header>
        <h1 className="font-display text-3xl">{t('account.orders')}</h1>
        <p className="mt-1.5 text-sm text-muted">{t('account.recentOrders')}</p>
      </header>

      {isLoading ? (
        <LoadingSpinner />
      ) : (data ?? []).length === 0 ? (
        <EmptyState title={t('account.noOrders')} icon={<FiPackage size={22} aria-hidden="true" />} />
      ) : (
        <div className="space-y-4">
          {(data ?? []).map((order) => (
            <Card key={order.id} hoverable className="p-5">
              <div className="flex flex-wrap items-center justify-between gap-4 border-b border-line pb-4">
                <div>
                  <p className="font-display text-lg">#{order.reference}</p>
                  <p className="mt-0.5 text-xs text-muted">{shortDate(order.date)}</p>
                </div>
                <div className="flex items-center gap-4">
                  <OrderStatusBadge status={order.status} />
                  <Price amount={order.total} />
                  <Link
                    to={`/compte/commandes/${order.reference}`}
                    className="flex items-center gap-1.5 text-[11px] uppercase tracking-[0.14em] text-amber transition-colors hover:text-gold"
                  >
                    {t('common.viewDetails')}
                    <FiChevronRight aria-hidden="true" size={13} className="rtl:rotate-180" />
                  </Link>
                </div>
              </div>

              <ul className="mt-4 flex flex-wrap gap-4">
                {order.lines.map((line) => (
                  <li key={`${order.id}-${line.productId}`} className="flex items-center gap-3">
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
      )}
    </div>
  )
}

export default Orders
