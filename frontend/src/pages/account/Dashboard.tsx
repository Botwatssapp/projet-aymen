import { Link } from 'react-router-dom'
import { useTranslation } from 'react-i18next'
import { FiHeart, FiMapPin, FiPlus, FiSettings, FiStar } from 'react-icons/fi'
import { buttonStyles } from '@/components/ui/Button'
import { Card, CardHeader } from '@/components/ui/Card'
import { EmptyState, LoadingSpinner } from '@/components/ui/Feedback'
import { Price } from '@/components/ui/Price'
import { ProductImage } from '@/components/ui/ProductImage'
import { OrderStatusBadge } from '@/components/features/OrderStatusBadge'
import { useAddresses, useOrders } from '@/hooks/useOrders'
import { useFormatters } from '@/hooks/useUi'
import { useAuthStore } from '@/store/auth'
import { useWishlistStore } from '@/store/wishlist'
import { clamp, initialsOf } from '@/lib/utils'

const NEXT_TIER_AT = 1500

export function Dashboard() {
  const { t } = useTranslation()
  const { shortDate } = useFormatters()
  const user = useAuthStore((state) => state.user)
  const orders = useOrders()
  const addresses = useAddresses()
  const wishlist = useWishlistStore((state) => state.entries)

  if (!user) return null

  const points = user.loyaltyPoints
  const progress = clamp((points / NEXT_TIER_AT) * 100, 0, 100)

  return (
    <div className="space-y-6">
      {/* Welcome */}
      <Card className="flex flex-wrap items-center justify-between gap-6">
        <div className="flex items-center gap-5">
          <span className="flex h-16 w-16 items-center justify-center rounded-full border-2 border-gold/40 bg-sand font-display text-xl text-gold-deep">
            {initialsOf(user.firstName, user.lastName)}
          </span>
          <div>
            <h1 className="font-display text-3xl">
              {t('account.welcome', { name: user.firstName })}
            </h1>
            <p className="mt-1 text-sm text-muted">{t('account.welcomeBody')}</p>
          </div>
        </div>

        <div className="min-w-56 rounded-md bg-sand/70 p-5 text-center">
          <p className="text-[9px] uppercase tracking-[0.2em] text-muted">{t('account.tier')}</p>
          <p className="mt-1.5 font-display text-lg text-gold-deep">{user.tier}</p>
          <div className="mt-3 h-1 overflow-hidden rounded-full bg-white">
            <div
              className="h-full rounded-full bg-linear-to-r from-gold-deep to-gold"
              style={{ width: `${progress}%` }}
            />
          </div>
          <p className="mt-2 text-[10px] text-muted">
            {t('account.pointsToNext', { points: Math.max(NEXT_TIER_AT - points, 0) })}
          </p>
        </div>
      </Card>

      <div className="grid gap-6 lg:grid-cols-[1.6fr_1fr]">
        {/* Recent orders */}
        <Card>
          <CardHeader
            title={t('account.recentOrders')}
            action={
              <Link
                to="/compte/commandes"
                className="text-[11px] uppercase tracking-[0.14em] text-muted transition-colors hover:text-amber"
              >
                {t('common.viewAll')}
              </Link>
            }
          />

          {orders.isLoading ? (
            <LoadingSpinner />
          ) : (orders.data?.items ?? []).length === 0 ? (
            <p className="text-sm text-muted">{t('account.noOrders')}</p>
          ) : (
            <div className="overflow-x-auto">
              <table className="w-full min-w-115 text-start text-sm">
                <thead>
                  <tr className="border-b border-line text-[10px] uppercase tracking-[0.14em] text-muted">
                    <th scope="col" className="pb-3 text-start font-medium">
                      {t('admin.orderId')}
                    </th>
                    <th scope="col" className="pb-3 text-start font-medium">
                      {t('admin.date')}
                    </th>
                    <th scope="col" className="pb-3 text-start font-medium">
                      {t('admin.status')}
                    </th>
                    <th scope="col" className="pb-3 text-end font-medium">
                      {t('common.total')}
                    </th>
                  </tr>
                </thead>
                <tbody className="divide-y divide-line">
                  {(orders.data?.items ?? []).slice(0, 3).map((order) => (
                    <tr key={order.id}>
                      <td className="py-3.5">
                        <Link
                          to={`/compte/commandes/${order.id}`}
                          className="text-dark-brown link-underline"
                        >
                          #{order.reference}
                        </Link>
                      </td>
                      <td className="py-3.5 text-muted">{shortDate(order.date)}</td>
                      <td className="py-3.5">
                        <OrderStatusBadge status={order.status} />
                      </td>
                      <td className="py-3.5 text-end">
                        <Price amount={order.total} size="sm" />
                      </td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          )}
        </Card>

        {/* Wishlist */}
        <Card>
          <CardHeader
            title={t('account.wishlist')}
            icon={<FiHeart size={15} aria-hidden="true" />}
          />
          {wishlist.length === 0 ? (
            <EmptyState
              title={t('account.noWishlist')}
              className="border-0 bg-transparent px-0 py-6"
            />
          ) : (
            <ul className="space-y-4">
              {wishlist.slice(0, 2).map((entry) => (
                <li key={entry.productId} className="flex items-center gap-3.5">
                  <Link
                    to={`/produit/${entry.slug}`}
                    className="h-14 w-12 shrink-0 overflow-hidden rounded-md bg-sand"
                  >
                    <ProductImage vessel={entry.vessel} hue={entry.hue} showLabel={false} />
                  </Link>
                  <span className="min-w-0 flex-1">
                    <Link to={`/produit/${entry.slug}`} className="block truncate text-sm">
                      {entry.name}
                    </Link>
                    <Price amount={entry.price} size="sm" />
                  </span>
                </li>
              ))}
            </ul>
          )}
          <Link to="/compte/favoris" className={`${buttonStyles('primary', 'md', true)} mt-5`}>
            {t('account.viewMyRituals')}
          </Link>
        </Card>
      </div>

      <div className="grid gap-6 lg:grid-cols-[1fr_1.6fr]">
        {/* Addresses */}
        <Card>
          <CardHeader title={t('account.addresses')} icon={<FiMapPin size={15} aria-hidden="true" />} />
          {(addresses.data ?? []).slice(0, 1).map((address) => (
            <div key={address.id} className="rounded-md border border-line bg-sand/25 p-4">
              <div className="flex items-start justify-between gap-3">
                <p className="text-sm font-medium text-dark-brown">{address.label}</p>
                {address.isDefault && (
                  <span className="rounded-full bg-sand px-2 py-0.5 text-[8px] uppercase tracking-[0.14em] text-gold-deep">
                    {t('account.default')}
                  </span>
                )}
              </div>
              <p className="mt-2 text-xs text-muted">{address.line1}</p>
              <p className="text-xs text-muted">
                {address.postalCode} {address.city}
              </p>
            </div>
          ))}
          <Link
            to="/compte/adresses"
            className="mt-4 flex items-center justify-center gap-2 rounded-md border border-dashed border-line py-3 text-xs text-muted transition-colors hover:border-gold hover:text-amber"
          >
            <FiPlus size={13} aria-hidden="true" />
            {t('account.addNew')}
          </Link>
        </Card>

        {/* Account details + points */}
        <Card>
          <CardHeader
            title={t('account.accountDetails')}
            icon={<FiSettings size={15} aria-hidden="true" />}
          />
          <div className="grid gap-6 sm:grid-cols-[1.4fr_1fr]">
            <div className="space-y-5">
              <Field label={t('common.firstName')} value={`${user.firstName} ${user.lastName}`} />
              <Field label={t('common.email')} value={user.email} />
              <Field label={t('common.password')} value="••••••••••" />
              <Link
                to="/compte/profil"
                className="inline-block text-xs text-amber transition-colors hover:text-gold"
              >
                {t('account.editProfile')} →
              </Link>
            </div>

            <div className="flex flex-col items-center justify-center rounded-md bg-sand/60 p-5 text-center">
              <span className="flex h-11 w-11 items-center justify-center rounded-full bg-white text-gold">
                <FiStar aria-hidden="true" />
              </span>
              <p className="mt-3 font-display text-2xl text-gold-deep">
                {points.toLocaleString('fr-FR')}
              </p>
              <p className="text-[9px] uppercase tracking-[0.16em] text-muted">
                {t('account.points')}
              </p>
              <p className="mt-2 text-[10px] text-muted">
                {t('account.nextReward', { points: NEXT_TIER_AT })}
              </p>
            </div>
          </div>
        </Card>
      </div>
    </div>
  )
}

function Field({ label, value }: { label: string; value: string }) {
  return (
    <div className="border-b border-line pb-2">
      <p className="text-[9px] uppercase tracking-[0.18em] text-muted">{label}</p>
      <p className="mt-1 truncate text-sm text-dark-brown">{value}</p>
    </div>
  )
}

export default Dashboard
