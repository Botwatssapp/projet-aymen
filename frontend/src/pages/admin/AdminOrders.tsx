import { useState } from 'react'
import { useTranslation } from 'react-i18next'
import { FiDownload } from 'react-icons/fi'
import { AdminHeading, AdminPanel, AdminStatus, AdminTable } from './components'
import { adminOrders } from '@/data/admin'
import { cn, formatShortDate } from '@/lib/utils'
import type { OrderStatus } from '@/types'

const FILTERS: (OrderStatus | 'all')[] = [
  'all',
  'pending',
  'processing',
  'shipped',
  'delivered',
  'cancelled',
]

export function AdminOrders() {
  const { t } = useTranslation()
  const [filter, setFilter] = useState<OrderStatus | 'all'>('all')

  const rows = filter === 'all' ? adminOrders : adminOrders.filter((row) => row.status === filter)

  return (
    <>
      <AdminHeading
        title={t('admin.orders')}
        subtitle={`${adminOrders.length} ${t('admin.orders').toLowerCase()}`}
        action={
          <button
            type="button"
            className="flex items-center gap-2 rounded-full border border-white/10 px-4 py-2 text-[11px] text-[#e7dccb]/70 transition-colors hover:border-gold/50 hover:text-gold"
          >
            <FiDownload size={13} aria-hidden="true" />
            {t('admin.exportData')}
          </button>
        }
      />

      <AdminPanel>
        <div className="mb-6 flex flex-wrap gap-2">
          {FILTERS.map((entry) => (
            <button
              key={entry}
              type="button"
              onClick={() => setFilter(entry)}
              aria-pressed={filter === entry}
              className={cn(
                'rounded-full px-4 py-1.5 text-[10px] uppercase tracking-[0.14em] transition-colors',
                filter === entry
                  ? 'bg-gold text-[#1d1512]'
                  : 'border border-white/8 text-[#e7dccb]/50 hover:border-gold/40 hover:text-gold',
              )}
            >
              {entry === 'all' ? t('common.viewAll') : t(`order.status.${entry}`)}
            </button>
          ))}
        </div>

        <AdminTable
          headers={[
            t('admin.orderId'),
            t('admin.customer'),
            t('admin.product'),
            t('admin.date'),
            t('admin.status'),
            t('admin.total'),
          ]}
        >
          {rows.map((order) => (
            <tr key={order.reference}>
              <td className="py-3.5 text-[#e7dccb]/80">#{order.reference}</td>
              <td className="py-3.5 text-gold">{order.customer}</td>
              <td className="py-3.5 text-[#e7dccb]/60">{order.product}</td>
              <td className="py-3.5 text-[#e7dccb]/45">{formatShortDate(order.date)}</td>
              <td className="py-3.5">
                <AdminStatus status={order.status} />
              </td>
              <td className="py-3.5 text-end text-[#e7dccb]">{order.total}</td>
            </tr>
          ))}
        </AdminTable>
      </AdminPanel>
    </>
  )
}

export default AdminOrders
