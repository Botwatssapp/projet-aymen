import { Link } from 'react-router-dom'
import { useQuery } from '@tanstack/react-query'
import { useTranslation } from 'react-i18next'
import {
  FiBarChart2,
  FiCalendar,
  FiDollarSign,
  FiShoppingBag,
  FiTrendingUp,
  FiUsers,
} from 'react-icons/fi'
import type { IconType } from 'react-icons'
import { fetchAdminDashboard } from '@/api/admin'
import {
  hasSalesTrendData,
  isDashboardEmpty,
  mapAdminDashboardKpis,
  mapRecentOrderStatus,
  maxSalesTrendTotal,
  formatRecentOrderTotal,
} from '@/api/adminDashboardMapper'
import { USE_MOCKS } from '@/api/client'
import { ApiClientError } from '@/api/errors'
import { EmptyState, ErrorState, LoadingSpinner } from '@/components/ui/Feedback'
import { Button } from '@/components/ui/Button'
import { AdminHeading, AdminPanel, AdminStatus, AdminTable } from './components'
import { cn } from '@/lib/utils'

const KPI_ICONS: Record<string, IconType> = {
  revenue: FiDollarSign,
  orders: FiShoppingBag,
  customers: FiUsers,
  average: FiTrendingUp,
}

export function AdminDashboard() {
  const { t, i18n } = useTranslation()
  const locale = i18n.language === 'ar' ? 'ar-MA' : i18n.language === 'en' ? 'en-US' : 'fr-MA'

  const { data, isLoading, isError, error, refetch, isFetching } = useQuery({
    queryKey: ['admin', 'dashboard'],
    queryFn: fetchAdminDashboard,
    enabled: !USE_MOCKS,
    staleTime: 30_000,
  })

  if (USE_MOCKS) {
    return (
      <EmptyState
        title={t('admin.dashboardRequiresApi')}
        description={t('admin.dashboardRequiresApiBody')}
        className="border-white/10 bg-[#211814] text-[#e7dccb]"
      />
    )
  }

  if (isLoading) {
    return (
      <div className="flex min-h-[50vh] items-center justify-center">
        <LoadingSpinner label={t('admin.dashboardLoading')} className="text-[#e7dccb]/70" />
      </div>
    )
  }

  if (isError) {
    const apiError = error instanceof ApiClientError ? error : null
    const description =
      apiError?.status === 403 ? t('admin.dashboardForbidden') : apiError?.message ?? t('errors.genericBody')

    return (
      <ErrorState
        title={t('errors.genericTitle')}
        description={description}
        onRetry={() => void refetch()}
        className="border-white/10 bg-[#211814] text-[#e7dccb]"
      />
    )
  }

  if (!data) {
    return (
      <ErrorState
        description={t('errors.genericBody')}
        onRetry={() => void refetch()}
        className="border-white/10 bg-[#211814] text-[#e7dccb]"
      />
    )
  }

  const kpis = mapAdminDashboardKpis(data, locale)
  const chartMax = maxSalesTrendTotal(data.sales_trend)
  const showChart = hasSalesTrendData(data.sales_trend)
  const empty = isDashboardEmpty(data)

  return (
    <>
      <AdminHeading
        title={t('admin.overviewTitle')}
        subtitle={t('admin.overviewSubtitle')}
        action={
          <div className="flex flex-wrap items-center gap-3">
            <button
              type="button"
              disabled
              className="flex cursor-not-allowed items-center gap-2 rounded-full border border-white/10 px-4 py-2 text-[11px] text-[#e7dccb]/40"
            >
              <FiCalendar size={13} aria-hidden="true" />
              {t('admin.lastSevenDays')}
            </button>
            <Button variant="ghost" size="sm" disabled className="opacity-40">
              {t('admin.exportData')}
            </Button>
          </div>
        }
      />

      {empty && (
        <EmptyState
          title={t('admin.dashboardEmptyTitle')}
          description={t('admin.dashboardEmptyBody')}
          className="mb-5 border-white/10 bg-[#211814] text-[#e7dccb]"
        />
      )}

      <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        {kpis.map((kpi) => {
          const Icon = KPI_ICONS[kpi.icon] ?? FiBarChart2
          return (
            <article key={kpi.key} className="rounded-xl border border-white/6 bg-[#211814] p-5">
              <div className="flex items-start justify-between">
                <span className="flex h-9 w-9 items-center justify-center rounded-md bg-white/5 text-gold">
                  <Icon size={15} aria-hidden="true" />
                </span>
              </div>
              <p className="mt-6 text-[9px] uppercase tracking-[0.18em] text-[#e7dccb]/40">
                {t(kpi.labelKey)}
              </p>
              <p className="mt-1.5 font-display text-2xl text-[#e7dccb]">{kpi.value}</p>
              {kpi.hint && (
                <p className="mt-2 text-[10px] text-[#e7dccb]/45">{kpi.hint}</p>
              )}
            </article>
          )
        })}
      </div>

      <div className="mt-5 grid gap-5 lg:grid-cols-[1.6fr_1fr]">
        <AdminPanel
          title={t('admin.salesPerformance')}
          action={
            <span className="flex items-center gap-2 text-[10px] uppercase tracking-[0.14em] text-[#e7dccb]/45">
              <span className="h-2 w-2 rounded-full bg-gold" aria-hidden="true" />
              {t('admin.lastSevenDays')}
            </span>
          }
        >
          {showChart ? (
            <div
              className="flex h-56 items-end justify-between gap-3"
              role="img"
              aria-label={t('admin.salesPerformance')}
            >
              {data.sales_trend.map((point) => (
                <div key={point.date} className="flex flex-1 flex-col items-center gap-2">
                  <div className="flex h-48 w-full items-end justify-center">
                    <div
                      className={cn(
                        'w-full rounded-t-md bg-linear-to-t from-[#a97f22] to-gold transition-[height] duration-700',
                        point.total === 0 && 'opacity-20',
                      )}
                      style={{ height: `${(point.total / chartMax) * 100}%` }}
                    />
                  </div>
                  <span className="text-[9px] uppercase tracking-[0.14em] text-[#e7dccb]/35">
                    {point.label}
                  </span>
                </div>
              ))}
            </div>
          ) : (
            <p className="py-12 text-center text-sm text-[#e7dccb]/45">{t('admin.dashboardNoSalesTrend')}</p>
          )}
        </AdminPanel>

        <AdminPanel title={t('admin.topRituals')}>
          <p className="py-12 text-center text-sm text-[#e7dccb]/45">{t('admin.dashboardSectionPending')}</p>
          <Link
            to="/admin/catalogue"
            className="block rounded-md border border-white/10 py-2.5 text-center text-[10px] uppercase tracking-[0.16em] text-[#e7dccb]/60 transition-colors hover:border-gold/50 hover:text-gold"
          >
            {t('admin.viewAllProducts')}
          </Link>
        </AdminPanel>
      </div>

      <div className="mt-5 grid gap-5 lg:grid-cols-[1.6fr_1fr]">
        <AdminPanel
          title={t('admin.recentOrders')}
          action={
            <Link
              to="/admin/commandes"
              className="text-[10px] uppercase tracking-[0.16em] text-[#e7dccb]/50 underline-offset-4 transition-colors hover:text-gold hover:underline"
            >
              {t('common.viewAll')}
            </Link>
          }
        >
          {data.recent_orders.length === 0 ? (
            <p className="py-8 text-center text-sm text-[#e7dccb]/45">{t('admin.dashboardNoRecentOrders')}</p>
          ) : (
            <AdminTable
              headers={[
                t('admin.orderId'),
                t('admin.product'),
                t('admin.status'),
                t('admin.total'),
              ]}
            >
              {data.recent_orders.map((order) => (
                <tr key={order.order_number}>
                  <td className="py-3.5 text-[#e7dccb]/80">#{order.order_number}</td>
                  <td className="py-3.5 text-[#e7dccb]/60">
                    {order.line_preview || `${order.items_count} article(s)`}
                  </td>
                  <td className="py-3.5">
                    <AdminStatus status={mapRecentOrderStatus(order.status)} />
                  </td>
                  <td className="py-3.5 text-end text-[#e7dccb]">
                    {formatRecentOrderTotal(order.grand_total, order.currency, locale)}
                  </td>
                </tr>
              ))}
            </AdminTable>
          )}
        </AdminPanel>

        <AdminPanel title={t('admin.stockMonitor')}>
          <p className="py-12 text-center text-sm text-[#e7dccb]/45">{t('admin.dashboardSectionPending')}</p>
        </AdminPanel>
      </div>

      {isFetching && !isLoading && (
        <p className="mt-4 text-center text-[10px] text-[#e7dccb]/35" role="status">
          {t('admin.dashboardRefreshing')}
        </p>
      )}
    </>
  )
}

export default AdminDashboard