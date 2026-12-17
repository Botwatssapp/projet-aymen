import { useEffect, useMemo, useState, type ReactNode } from 'react'
import { useTranslation } from 'react-i18next'
import { FiDownload, FiX } from 'react-icons/fi'
import { AdminHeading, AdminPanel, AdminStatus, AdminTable } from './components'
import { cn, formatShortDate } from '@/lib/utils'
import type { OrderStatus } from '@/types'
import { USE_MOCKS } from '@/api/client'
import { EmptyState, ErrorState, LoadingSpinner } from '@/components/ui/Feedback'
import { Button } from '@/components/ui/Button'
import { Input } from '@/components/ui/Input'
import {
  adminSummaryStatus,
  formatAdminOrderTotal,
  orderFilterToApiStatus,
  paymentFilterToApi,
  staffCanManageOrder,
  staffCanManageShipping,
} from '@/api/adminOrderMapper'
import {
  useAdminOrderDetail,
  useAdminOrderShippingMutation,
  useAdminOrderStatusMutation,
  useAdminOrdersPage,
  useAdminStaff,
} from '@/hooks/useAdminOrders'
import { normalizeOrderStatus } from '@/api/orderMapper'
import { formatPrice } from '@/lib/utils'
import { AdminOrderRefundsPanel } from './AdminOrderRefundsPanel'

const STATUS_FILTERS: (OrderStatus | 'all')[] = [
  'all',
  'pending',
  'payment_pending',
  'processing',
  'shipped',
  'delivered',
  'cancelled',
]

const PAYMENT_FILTERS = ['all', 'unpaid', 'pending', 'paid', 'failed', 'refunded'] as const

export function AdminOrders() {
  const { t, i18n } = useTranslation()
  const locale = i18n.language === 'ar' ? 'ar-MA' : i18n.language === 'en' ? 'en-US' : 'fr-MA'

  const [page, setPage] = useState(1)
  const [search, setSearch] = useState('')
  const [debouncedSearch, setDebouncedSearch] = useState('')
  const [statusFilter, setStatusFilter] = useState<OrderStatus | 'all'>('all')
  const [paymentFilter, setPaymentFilter] = useState<(typeof PAYMENT_FILTERS)[number]>('all')
  const [selectedId, setSelectedId] = useState<string | null>(null)
  const [statusDraft, setStatusDraft] = useState('')
  const [statusComment, setStatusComment] = useState('')
  const [carrier, setCarrier] = useState('')
  const [trackingNumber, setTrackingNumber] = useState('')
  const [trackingUrl, setTrackingUrl] = useState('')
  const [flash, setFlash] = useState<{ type: 'ok' | 'err'; message: string } | null>(null)

  useEffect(() => {
    const timer = setTimeout(() => setDebouncedSearch(search.trim()), 300)
    return () => clearTimeout(timer)
  }, [search])

  const listParams = useMemo(
    () => ({
      page,
      per_page: 15,
      q: debouncedSearch || undefined,
      status: orderFilterToApiStatus(statusFilter),
      payment_status: paymentFilterToApi(paymentFilter),
    }),
    [page, debouncedSearch, statusFilter, paymentFilter],
  )

  const staffQuery = useAdminStaff()
  const listQuery = useAdminOrdersPage(listParams)
  const detailQuery = useAdminOrderDetail(selectedId)
  const statusMutation = useAdminOrderStatusMutation()
  const shippingMutation = useAdminOrderShippingMutation()

  const permissions = staffQuery.data?.capabilities.permissions ?? []
  const isAdmin = staffQuery.data?.capabilities.is_administrator ?? false
  const canManage = staffCanManageOrder(permissions, isAdmin)
  const canShip = staffCanManageShipping(permissions, isAdmin)
  const canRefund = isAdmin || permissions.includes('orders.refund')

  useEffect(() => {
    if (detailQuery.data?.allowed_admin_transitions?.length) {
      setStatusDraft(detailQuery.data.allowed_admin_transitions[0])
    }
    const shipment = detailQuery.data?.shipments?.[0]
    if (shipment) {
      setCarrier(shipment.carrier ?? '')
      setTrackingNumber(shipment.tracking_number ?? '')
      setTrackingUrl(shipment.tracking_url ?? '')
    }
  }, [detailQuery.data])

  if (USE_MOCKS) {
    return (
      <EmptyState
        title={t('admin.ordersRequiresApi')}
        description={t('admin.dashboardRequiresApiBody')}
        className="border-white/10 bg-[#211814] text-[#e7dccb]"
      />
    )
  }

  if (listQuery.isLoading && !listQuery.data) {
    return (
      <div className="flex min-h-[50vh] items-center justify-center">
        <LoadingSpinner label={t('admin.ordersLoading')} className="text-[#e7dccb]/70" />
      </div>
    )
  }

  if (listQuery.isError) {
    return (
      <ErrorState
        description={t('errors.genericBody')}
        onRetry={() => void listQuery.refetch()}
        className="border-white/10 bg-[#211814] text-[#e7dccb]"
      />
    )
  }

  const rows = listQuery.data?.items ?? []
  const meta = listQuery.data?.meta
  const total = meta?.total ?? rows.length

  return (
    <>
      <AdminHeading
        title={t('admin.orders')}
        subtitle={`${total} ${t('admin.orders').toLowerCase()}`}
        action={
          <button
            type="button"
            disabled
            className="flex cursor-not-allowed items-center gap-2 rounded-full border border-white/10 px-4 py-2 text-[11px] text-[#e7dccb]/40"
          >
            <FiDownload size={13} aria-hidden="true" />
            {t('admin.exportData')}
          </button>
        }
      />

      {flash && (
        <p
          role="status"
          className={cn(
            'mb-4 rounded-lg border px-4 py-2 text-sm',
            flash.type === 'ok'
              ? 'border-[#4f7a52]/40 bg-[#4f7a52]/10 text-[#8dc194]'
              : 'border-[#b0452f]/40 bg-[#b0452f]/10 text-[#e08b76]',
          )}
        >
          {flash.message}
        </p>
      )}

      <AdminPanel>
        <div className="mb-4 flex flex-col gap-3 lg:flex-row lg:items-center">
          <Input
            value={search}
            onChange={(e) => {
              setSearch(e.target.value)
              setPage(1)
            }}
            placeholder={t('admin.orderSearchPlaceholder')}
            className="max-w-sm border-white/10 bg-[#1a1210] text-[#e7dccb]"
          />
        </div>

        <div className="mb-4 flex flex-wrap gap-2">
          {STATUS_FILTERS.map((entry) => (
            <button
              key={entry}
              type="button"
              onClick={() => {
                setStatusFilter(entry)
                setPage(1)
              }}
              aria-pressed={statusFilter === entry}
              className={cn(
                'rounded-full px-4 py-1.5 text-[10px] uppercase tracking-[0.14em] transition-colors',
                statusFilter === entry
                  ? 'bg-gold text-[#1d1512]'
                  : 'border border-white/8 text-[#e7dccb]/50 hover:border-gold/40 hover:text-gold',
              )}
            >
              {entry === 'all' ? t('common.viewAll') : t(`order.status.${entry}`)}
            </button>
          ))}
        </div>

        <div className="mb-6 flex flex-wrap gap-2">
          {PAYMENT_FILTERS.map((entry) => (
            <button
              key={entry}
              type="button"
              onClick={() => {
                setPaymentFilter(entry)
                setPage(1)
              }}
              aria-pressed={paymentFilter === entry}
              className={cn(
                'rounded-full px-3 py-1 text-[9px] uppercase tracking-[0.12em] transition-colors',
                paymentFilter === entry
                  ? 'bg-white/12 text-gold'
                  : 'border border-white/6 text-[#e7dccb]/40 hover:text-[#e7dccb]/70',
              )}
            >
              {entry === 'all' ? t('admin.paymentAll') : t(`order.paymentStatus.${entry}`)}
            </button>
          ))}
        </div>

        {rows.length === 0 ? (
          <p className="py-10 text-center text-sm text-[#e7dccb]/45">{t('admin.dashboardNoRecentOrders')}</p>
        ) : (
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
              <tr
                key={order.id}
                className="cursor-pointer hover:bg-white/3"
                onClick={() => setSelectedId(order.id)}
              >
                <td className="py-3.5 text-[#e7dccb]/80">#{order.order_number}</td>
                <td className="py-3.5 text-gold">
                  {order.customer_name ?? order.customer_email}
                </td>
                <td className="py-3.5 text-[#e7dccb]/60">
                  {order.line_preview ?? `${order.items_count ?? 0} ${t('admin.items')}`}
                </td>
                <td className="py-3.5 text-[#e7dccb]/45">
                  {order.placed_at ? formatShortDate(order.placed_at, locale) : '—'}
                </td>
                <td className="py-3.5">
                  <AdminStatus status={adminSummaryStatus(order.status)} />
                </td>
                <td className="py-3.5 text-end text-[#e7dccb]">{formatAdminOrderTotal(order, locale)}</td>
              </tr>
            ))}
          </AdminTable>
        )}

        {(meta?.last_page ?? 1) > 1 && (
          <div className="mt-6 flex items-center justify-center gap-3">
            <Button
              variant="outline"
              size="sm"
              disabled={page <= 1}
              onClick={() => setPage((p) => Math.max(1, p - 1))}
            >
              {t('common.previous')}
            </Button>
            <span className="text-xs text-[#e7dccb]/50">
              {page} / {meta?.last_page ?? 1}
            </span>
            <Button
              variant="outline"
              size="sm"
              disabled={page >= (meta?.last_page ?? 1)}
              onClick={() => setPage((p) => p + 1)}
            >
              {t('common.next')}
            </Button>
          </div>
        )}
      </AdminPanel>

      {selectedId && (
        <AdminOrderDrawer onClose={() => setSelectedId(null)}>
          {detailQuery.isLoading && (
            <div className="flex justify-center py-20">
              <LoadingSpinner label={t('common.loading')} className="text-[#e7dccb]/70" />
            </div>
          )}
          {detailQuery.isError && (
            <ErrorState
              onRetry={() => void detailQuery.refetch()}
              className="border-white/10 bg-[#211814] text-[#e7dccb]"
            />
          )}
          {detailQuery.data && (
            <div className="space-y-6">
              <header className="flex items-start justify-between gap-4">
                <div>
                  <h2 className="font-display text-xl text-[#e7dccb]">
                    #{detailQuery.data.order_number}
                  </h2>
                  <p className="mt-1 text-sm text-[#e7dccb]/50">{detailQuery.data.customer.email}</p>
                  <div className="mt-2 flex flex-wrap gap-2">
                    <AdminStatus status={normalizeOrderStatus(detailQuery.data.status)} />
                    <span className="text-xs text-[#e7dccb]/50">
                      {detailQuery.data.payment_status_label}
                    </span>
                  </div>
                </div>
                <button
                  type="button"
                  className="rounded-full border border-white/10 p-2 text-[#e7dccb]/60 hover:text-gold"
                  onClick={() => setSelectedId(null)}
                  aria-label={t('common.close')}
                >
                  <FiX size={16} />
                </button>
              </header>

              <section className="rounded-lg border border-white/8 bg-[#1a1210] p-4 text-sm text-[#e7dccb]/70">
                <p>
                  {t('admin.total')}:{' '}
                  <strong className="text-gold">
                    {formatPrice(
                      detailQuery.data.totals.grand_total,
                      detailQuery.data.currency === 'EUR' || detailQuery.data.currency === 'USD'
                        ? detailQuery.data.currency
                        : 'MAD',
                      locale,
                    )}
                  </strong>
                </p>
                <ul className="mt-3 space-y-1">
                  {(detailQuery.data.items ?? []).map((item) => (
                    <li key={item.id}>
                      {item.quantity}× {item.name} — {formatPrice(item.line_total, 'MAD', locale)}
                    </li>
                  ))}
                </ul>
              </section>

              {canManage && (detailQuery.data.allowed_admin_transitions?.length ?? 0) > 0 && (
                <section className="space-y-3">
                  <h3 className="text-[10px] uppercase tracking-[0.16em] text-[#e7dccb]/45">
                    {t('admin.updateStatus')}
                  </h3>
                  <select
                    value={statusDraft}
                    onChange={(e) => setStatusDraft(e.target.value)}
                    className="w-full rounded-md border border-white/10 bg-[#211814] px-3 py-2 text-sm text-[#e7dccb]"
                  >
                    {(detailQuery.data.allowed_admin_transitions ?? []).map((value) => (
                      <option key={value} value={value}>
                        {t(`order.status.${normalizeOrderStatus(value)}`)}
                      </option>
                    ))}
                  </select>
                  <Input
                    value={statusComment}
                    onChange={(e) => setStatusComment(e.target.value)}
                    placeholder={t('admin.statusCommentPlaceholder')}
                    className="border-white/10 bg-[#211814] text-[#e7dccb]"
                  />
                  <Button
                    size="sm"
                    disabled={statusMutation.isPending}
                    onClick={() => {
                      statusMutation.mutate(
                        { id: detailQuery.data.id, status: statusDraft, comment: statusComment || undefined },
                        {
                          onSuccess: () => {
                            setFlash({ type: 'ok', message: t('admin.statusUpdated') })
                          },
                          onError: (err) => {
                            setFlash({ type: 'err', message: err.message })
                          },
                        },
                      )
                    }}
                  >
                    {t('admin.applyStatus')}
                  </Button>
                </section>
              )}

              {canRefund && detailQuery.data.id && (
                <AdminOrderRefundsPanel orderUuid={detailQuery.data.id} canRefund={canRefund} />
              )}

              {canShip && (
                <section className="space-y-3">
                  <h3 className="text-[10px] uppercase tracking-[0.16em] text-[#e7dccb]/45">
                    {t('admin.shippingUpdate')}
                  </h3>
                  <Input
                    value={carrier}
                    onChange={(e) => setCarrier(e.target.value)}
                    placeholder={t('admin.carrier')}
                    className="border-white/10 bg-[#211814] text-[#e7dccb]"
                  />
                  <Input
                    value={trackingNumber}
                    onChange={(e) => setTrackingNumber(e.target.value)}
                    placeholder={t('admin.trackingNumber')}
                    className="border-white/10 bg-[#211814] text-[#e7dccb]"
                  />
                  <Input
                    value={trackingUrl}
                    onChange={(e) => setTrackingUrl(e.target.value)}
                    placeholder={t('admin.trackingUrl')}
                    className="border-white/10 bg-[#211814] text-[#e7dccb]"
                  />
                  <Button
                    size="sm"
                    variant="outline"
                    disabled={shippingMutation.isPending}
                    onClick={() => {
                      shippingMutation.mutate(
                        {
                          id: detailQuery.data.id,
                          carrier: carrier || undefined,
                          tracking_number: trackingNumber || undefined,
                          tracking_url: trackingUrl || undefined,
                        },
                        {
                          onSuccess: () => setFlash({ type: 'ok', message: t('admin.shippingUpdated') }),
                          onError: (err) => setFlash({ type: 'err', message: err.message }),
                        },
                      )
                    }}
                  >
                    {t('admin.saveShipping')}
                  </Button>
                </section>
              )}

              {(detailQuery.data.history?.length ?? 0) > 0 && (
                <section>
                  <h3 className="mb-2 text-[10px] uppercase tracking-[0.16em] text-[#e7dccb]/45">
                    {t('admin.orderHistory')}
                  </h3>
                  <ul className="space-y-2 text-xs text-[#e7dccb]/55">
                    {detailQuery.data.history?.map((entry, index) => (
                      <li key={`${entry.at}-${index}`}>
                        {entry.at?.slice(0, 16)} — {entry.to}
                        {entry.comment ? ` (${entry.comment})` : ''}
                      </li>
                    ))}
                  </ul>
                </section>
              )}
            </div>
          )}
        </AdminOrderDrawer>
      )}
    </>
  )
}

function AdminOrderDrawer({ children, onClose }: { children: ReactNode; onClose: () => void }) {
  return (
    <div className="fixed inset-0 z-50 flex justify-end bg-black/50" role="dialog" aria-modal="true">
      <button type="button" className="flex-1" aria-label="close" onClick={onClose} />
      <aside className="h-full w-full max-w-lg overflow-y-auto border-l border-white/10 bg-[#17110e] p-6 shadow-2xl">
        {children}
      </aside>
    </div>
  )
}

export default AdminOrders