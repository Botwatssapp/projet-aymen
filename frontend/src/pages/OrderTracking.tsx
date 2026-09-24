import { useState } from 'react'
import type { FormEvent } from 'react'
import { useSearchParams } from 'react-router-dom'
import { useTranslation } from 'react-i18next'
import { FiPackage } from 'react-icons/fi'
import { Button } from '@/components/ui/Button'
import { EmptyState, LoadingSpinner } from '@/components/ui/Feedback'
import { OrderTimeline } from '@/components/features/OrderTimeline'
import { Price } from '@/components/ui/Price'
import { useOrder } from '@/hooks/useOrders'
import { useFormatters } from '@/hooks/useUi'

export function OrderTracking() {
  const { t } = useTranslation()
  const { date } = useFormatters()
  const [searchParams, setSearchParams] = useSearchParams()
  const reference = searchParams.get('ref') ?? ''
  const [input, setInput] = useState(reference)

  const { data: order, isFetching, isError } = useOrder(reference || undefined)

  const onSubmit = (event: FormEvent<HTMLFormElement>) => {
    event.preventDefault()
    setSearchParams(input ? { ref: input.trim() } : {})
  }

  return (
    <div className="container-au py-14 lg:py-20">
      <div className="mx-auto max-w-2xl text-center">
        <p className="eyebrow">{t('nav.account')}</p>
        <h1 className="mt-4 font-display text-4xl md:text-5xl">{t('order.trackingTitle')}</h1>
        <p className="mt-3 text-sm text-muted">{t('order.trackingSubtitle')}</p>

        <form onSubmit={onSubmit} className="mx-auto mt-8 flex max-w-md gap-2">
          <label htmlFor="tracking-ref" className="sr-only">
            {t('order.reference')}
          </label>
          <input
            id="tracking-ref"
            value={input}
            onChange={(event) => setInput(event.target.value)}
            placeholder={t('order.trackingPlaceholder')}
            className="flex-1 rounded-full border border-line bg-white px-5 py-3 text-sm outline-none focus:border-gold"
          />
          <Button type="submit" size="lg">
            {t('order.trackingCta')}
          </Button>
        </form>

        <p className="mt-3 text-[10px] uppercase tracking-[0.14em] text-muted">AUR-98231 · AUR-97442</p>
      </div>

      <div className="mx-auto mt-12 max-w-2xl">
        {isFetching && (
          <div className="flex justify-center py-10">
            <LoadingSpinner />
          </div>
        )}

        {!isFetching && reference && isError && (
          <EmptyState
            title={t('order.notFound')}
            icon={<FiPackage size={22} aria-hidden="true" />}
          />
        )}

        {!isFetching && order && (
          <div className="rounded-lg border border-line bg-white p-6 sm:p-8">
            <div className="flex flex-wrap items-center justify-between gap-4 border-b border-line pb-5">
              <div>
                <p className="font-display text-xl">{order.reference}</p>
                <p className="mt-1 text-xs text-muted">{date(order.date)}</p>
              </div>
              <Price amount={order.total} size="lg" />
            </div>

            {order.trackingNumber && (
              <p className="mt-5 text-xs text-muted">
                {order.carrier} · <span className="text-amber">{order.trackingNumber}</span>
              </p>
            )}

            <OrderTimeline className="mt-7" events={order.timeline} />
          </div>
        )}
      </div>
    </div>
  )
}

export default OrderTracking
