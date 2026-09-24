import { Link } from 'react-router-dom'
import { useTranslation } from 'react-i18next'
import {
  FiAlertCircle,
  FiBarChart2,
  FiCalendar,
  FiDollarSign,
  FiShoppingBag,
  FiTrendingUp,
  FiUsers,
} from 'react-icons/fi'
import type { IconType } from 'react-icons'
import { ProductImage } from '@/components/ui/ProductImage'
import { AdminHeading, AdminPanel, AdminStatus, AdminTable } from './components'
import { adminKpis, adminOrders, salesSeries, stockRows, topRituals } from '@/data/admin'
import { cn } from '@/lib/utils'

const KPI_ICONS: Record<string, IconType> = {
  revenue: FiDollarSign,
  orders: FiShoppingBag,
  customers: FiUsers,
  average: FiTrendingUp,
}

export function AdminDashboard() {
  const { t } = useTranslation()
  const maxSales = Math.max(...salesSeries.map((point) => point.previous))

  return (
    <>
      <AdminHeading
        title={t('admin.overviewTitle')}
        subtitle={t('admin.overviewSubtitle')}
        action={
          <div className="flex flex-wrap items-center gap-3">
            <button
              type="button"
              className="flex items-center gap-2 rounded-full border border-white/10 px-4 py-2 text-[11px] text-[#e7dccb]/70 transition-colors hover:border-gold/50 hover:text-gold"
            >
              <FiCalendar size={13} aria-hidden="true" />
              {t('admin.lastDays')}
            </button>
            <button
              type="button"
              className="rounded-full bg-linear-to-r from-[#c79a2f] to-gold px-5 py-2 text-[10px] font-semibold uppercase tracking-[0.16em] text-[#1d1512] transition-transform hover:-translate-y-px"
            >
              {t('admin.exportData')}
            </button>
          </div>
        }
      />

      {/* KPI cards */}
      <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        {adminKpis.map((kpi) => {
          const Icon = KPI_ICONS[kpi.icon] ?? FiBarChart2
          return (
            <article key={kpi.key} className="rounded-xl border border-white/6 bg-[#211814] p-5">
              <div className="flex items-start justify-between">
                <span className="flex h-9 w-9 items-center justify-center rounded-md bg-white/5 text-gold">
                  <Icon size={15} aria-hidden="true" />
                </span>
                <span
                  className={cn(
                    'text-[11px] font-medium',
                    kpi.delta >= 0 ? 'text-[#8dc194]' : 'text-[#e08b76]',
                  )}
                >
                  {kpi.delta >= 0 ? '+' : ''}
                  {kpi.delta}%
                </span>
              </div>
              <p className="mt-6 text-[9px] uppercase tracking-[0.18em] text-[#e7dccb]/40">
                {t(kpi.labelKey)}
              </p>
              <p className="mt-1.5 font-display text-2xl text-[#e7dccb]">{kpi.value}</p>
            </article>
          )
        })}
      </div>

      {/* Chart + top rituals */}
      <div className="mt-5 grid gap-5 lg:grid-cols-[1.6fr_1fr]">
        <AdminPanel
          title={t('admin.salesPerformance')}
          action={
            <span className="flex items-center gap-2 text-[10px] uppercase tracking-[0.14em] text-[#e7dccb]/45">
              <span className="h-2 w-2 rounded-full bg-gold" aria-hidden="true" />
              {t('admin.totalRevenue')}
            </span>
          }
        >
          <div className="flex h-56 items-end justify-between gap-3" role="img" aria-label={t('admin.salesPerformance')}>
            {salesSeries.map((point) => (
              <div key={point.label} className="flex flex-1 flex-col items-center gap-2">
                <div className="relative flex h-48 w-full items-end justify-center">
                  <div
                    className="absolute bottom-0 w-full rounded-t-md bg-white/5"
                    style={{ height: `${(point.previous / maxSales) * 100}%` }}
                  />
                  <div
                    className="relative w-full rounded-t-md bg-linear-to-t from-[#a97f22] to-gold transition-[height] duration-700"
                    style={{ height: `${(point.current / maxSales) * 100}%` }}
                  />
                </div>
                <span className="text-[9px] uppercase tracking-[0.14em] text-[#e7dccb]/35">
                  {point.label}
                </span>
              </div>
            ))}
          </div>
        </AdminPanel>

        <AdminPanel title={t('admin.topRituals')}>
          <ul className="space-y-5">
            {topRituals.map((ritual) => (
              <li key={ritual.id} className="flex items-center gap-3.5">
                <span className="h-12 w-11 shrink-0 overflow-hidden rounded-md bg-black/20">
                  <ProductImage vessel={ritual.vessel} hue={ritual.hue} showLabel={false} />
                </span>
                <span className="min-w-0 flex-1">
                  <span className="block truncate text-sm text-gold">{ritual.name}</span>
                  <span className="block text-[10px] text-[#e7dccb]/40">
                    {ritual.sales} {t('admin.totalOrders').toLowerCase()}
                  </span>
                </span>
                <span className="text-sm font-medium text-[#e7dccb]">{ritual.revenue}</span>
              </li>
            ))}
          </ul>

          <Link
            to="/admin/catalogue"
            className="mt-7 block rounded-md border border-white/10 py-2.5 text-center text-[10px] uppercase tracking-[0.16em] text-[#e7dccb]/60 transition-colors hover:border-gold/50 hover:text-gold"
          >
            {t('admin.viewAllProducts')}
          </Link>
        </AdminPanel>
      </div>

      {/* Recent orders + stock */}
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
          <AdminTable
            headers={[t('admin.orderId'), t('admin.customer'), t('admin.product'), t('admin.status'), t('admin.total')]}
          >
            {adminOrders.slice(0, 4).map((order) => (
              <tr key={order.reference}>
                <td className="py-3.5 text-[#e7dccb]/80">#{order.reference}</td>
                <td className="py-3.5 text-gold">{order.customer}</td>
                <td className="py-3.5 text-[#e7dccb]/60">{order.product}</td>
                <td className="py-3.5">
                  <AdminStatus status={order.status} />
                </td>
                <td className="py-3.5 text-end text-[#e7dccb]">{order.total}</td>
              </tr>
            ))}
          </AdminTable>
        </AdminPanel>

        <AdminPanel title={t('admin.stockMonitor')}>
          <ul className="space-y-5">
            {stockRows.map((row) => {
              const ratio = (row.left / row.capacity) * 100
              const critical = ratio < 15
              return (
                <li key={row.name}>
                  <div className="flex items-center justify-between text-sm">
                    <span className="text-[#e7dccb]/80">{row.name}</span>
                    <span className={critical ? 'text-[#e08b76]' : 'text-gold'}>
                      {row.left} {t('admin.left')}
                    </span>
                  </div>
                  <div className="mt-2 h-1 overflow-hidden rounded-full bg-white/6">
                    <div
                      className={cn(
                        'h-full rounded-full',
                        critical
                          ? 'bg-linear-to-r from-[#b0452f] to-[#e08b76]'
                          : 'bg-linear-to-r from-[#a97f22] to-gold',
                      )}
                      style={{ width: `${Math.max(ratio, 6)}%` }}
                    />
                  </div>
                </li>
              )
            })}
          </ul>

          <div className="mt-7 rounded-lg border border-gold/20 bg-gold/6 p-5">
            <p className="flex items-center gap-2 text-[9px] font-semibold uppercase tracking-[0.18em] text-gold">
              <FiAlertCircle size={13} aria-hidden="true" />
              {t('admin.inventoryInsight')}
            </p>
            <p className="mt-2.5 text-xs leading-relaxed text-[#e7dccb]/60">
              {t('admin.inventoryBody')}
            </p>
          </div>
        </AdminPanel>
      </div>
    </>
  )
}

export default AdminDashboard
