import { Link, useLocation } from 'react-router-dom'
import { useTranslation } from 'react-i18next'
import { FiCheck } from 'react-icons/fi'
import { buttonStyles } from '@/components/ui/Button'
import { Price } from '@/components/ui/Price'
import { ProductImage } from '@/components/ui/ProductImage'
import { useFormatters } from '@/hooks/useUi'
import type { Order } from '@/types'

export function OrderSuccess() {
  const { t } = useTranslation()
  const { price, date } = useFormatters()
  const location = useLocation()
  const order = (location.state as { order?: Order } | null)?.order

  return (
    <div className="container-au py-16 lg:py-24">
      <div className="mx-auto max-w-2xl text-center">
        <span className="mx-auto flex h-16 w-16 items-center justify-center rounded-full border border-gold/40 bg-gold/10 text-gold-deep">
          <FiCheck size={26} aria-hidden="true" />
        </span>
        <h1 className="mt-7 font-display text-4xl md:text-5xl">
          {order?.paymentStatus === 'unpaid' ? t('order.successTitleUnpaid') : t('order.successTitle')}
        </h1>
        <p className="mt-4 text-sm text-muted">
          {order?.paymentStatus === 'unpaid' ? t('order.successBodyUnpaid') : t('order.successBody')}
        </p>
        {order?.paymentStatus === 'unpaid' && (
          <p className="mt-3 rounded-md border border-amber/40 bg-amber/8 px-4 py-3 text-sm text-dark-brown">
            {t('checkout.paymentPendingNotice')}
          </p>
        )}

        {order && (
          <p className="mt-6 inline-flex items-center gap-3 rounded-full border border-line bg-white px-5 py-2.5 text-xs uppercase tracking-[0.16em]">
            <span className="text-muted">{t('order.reference')}</span>
            <span className="font-medium text-amber">{order.reference}</span>
          </p>
        )}
      </div>

      {order && (
        <div className="mx-auto mt-12 max-w-2xl rounded-lg border border-line bg-white p-6 sm:p-8">
          <div className="flex flex-wrap items-center justify-between gap-3 border-b border-line pb-5">
            <p className="font-display text-lg">{t('checkout.orderSummary')}</p>
            <p className="text-xs text-muted">{date(order.date)}</p>
          </div>

          <ul className="mt-5 space-y-4">
            {order.lines.map((line) => (
              <li key={`${line.productId}-${line.variantLabel}`} className="flex items-center gap-4">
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
            <div className="flex justify-between border-t border-line pt-3">
              <dt className="font-medium text-dark-brown">{t('common.total')}</dt>
              <dd>
                <Price amount={order.total} />
              </dd>
            </div>
          </dl>

          <div className="mt-6 rounded-md bg-sand/45 p-5 text-sm">
            <p className="text-[10px] uppercase tracking-[0.16em] text-muted">
              {t('checkout.shippingAddress')}
            </p>
            <p className="mt-2 text-dark-brown">{order.address.fullName}</p>
            <p className="text-muted">
              {order.address.line1}
              {order.address.line2 ? `, ${order.address.line2}` : ''}
            </p>
            <p className="text-muted">
              {order.address.postalCode} {order.address.city}, {order.address.country}
            </p>
          </div>
        </div>
      )}

      <div className="mt-10 flex flex-wrap justify-center gap-4">
        <Link
          to={order ? `/compte/commandes/${order.id}` : '/compte/commandes'}
          className={buttonStyles('primary', 'lg')}
        >
          {t('account.orderDetails')}
        </Link>
        <Link to="/boutique" className={buttonStyles('outline', 'lg')}>
          {t('order.continueShopping')}
        </Link>
      </div>
    </div>
  )
}

export default OrderSuccess
