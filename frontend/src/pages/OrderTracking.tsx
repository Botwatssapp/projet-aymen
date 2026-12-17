import { useState } from 'react'
import type { FormEvent } from 'react'
import { Link, useNavigate, useSearchParams } from 'react-router-dom'
import { useTranslation } from 'react-i18next'
import { FiPackage } from 'react-icons/fi'
import { Button } from '@/components/ui/Button'
import { EmptyState, LoadingSpinner } from '@/components/ui/Feedback'
import { OrderTimeline } from '@/components/features/OrderTimeline'
import { Price } from '@/components/ui/Price'
import { USE_MOCKS } from '@/api/client'
import { useOrder } from '@/hooks/useOrders'
import { useFormatters } from '@/hooks/useUi'
import { useAuthStore } from '@/store/auth'

export function OrderTracking() {
  const { t } = useTranslation()
  const { date } = useFormatters()
  const navigate = useNavigate()
  const token = useAuthStore((state) => state.token)
  const [searchParams, setSearchParams] = useSearchParams()
  const reference = searchParams.get('ref') ?? ''
  const [input, setInput] = useState(reference)

  const canLookup = Boolean(token) && Boolean(reference)
  const { data: order, isFetching, isError } = useOrder(canLookup ? reference : undefined)

  const onSubmit = (event: FormEvent<HTMLFormElement>) => {
    event.preventDefault()
    const trimmed = input.trim()
    if (!token && !USE_MOCKS) {
      navigate('/connexion', { state: { from: `/suivi-commande${trimmed ? `?ref=${encodeURIComponent(trimmed)}` : ''}` } })
      return
    }
    setSearchParams(trimmed ? { ref: trimmed } : {})
  }

  return (
    <div className="container-au py-14 lg:py-20">
      <div className="mx-auto max-w-2xl text-center">
        <p className="eyebrow">{t('nav.account')}</p>
        <h1 className="mt-4 font-display text-4xl md:text-5xl">{t('order.trackingTitle')}</h1>
        <p className="mt-3 text-sm text-muted">{t('order.trackingSubtitle')}</p>

        {!token && !USE_MOCKS && (
          <p className="mx-auto mt-6 max-w-md text-sm text-muted">
            {t('order.trackingAuthHint', {
              defaultValue:
                'Connectez-vous pour consulter une commande à partir de son numéro ou de son identifiant.',
            })}{' '}
            <Link to="/connexion" className="text-amber hover:text-gold">
              {t('nav.login')}
            </Link>
          </p>
        )}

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
            {token || USE_MOCKS ? t('order.trackingCta') : t('nav.login')}
          </Button>
        </form>

        {token && (
          <p className="mt-4 text-xs text-muted">
            <Link to="/compte/commandes" className="text-amber hover:text-gold">
              {t('account.orders')}
            </Link>
          </p>
        )}
      </div>

      <div className="mx-auto mt-12 max-w-2xl">
        {canLookup && isFetching && (
          <div className="flex justify-center py-10">
            <LoadingSpinner />
          </div>
        )}

        {canLookup && !isFetching && isError && (
          <EmptyState
            title={t('order.notFound')}
            icon={<FiPackage size={22} aria-hidden="true" />}
          />
        )}

        {canLookup && !isFetching && order && (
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

            <Button className="mt-8" variant="outline" size="md" onClick={() => navigate(`/compte/commandes/${order.id}`)}>
              {t('order.viewDetails', { defaultValue: 'Voir le détail' })}
            </Button>
          </div>
        )}
      </div>
    </div>
  )
}

export default OrderTracking