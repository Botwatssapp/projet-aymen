import { useMemo, useState } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { useTranslation } from 'react-i18next'
import { FiX } from 'react-icons/fi'
import {
  acceptReturn,
  approveReturnAppeal,
  fetchAdminReturnDetail,
  fetchAdminReturnsPage,
  fetchReturnStats,
  inspectReturn,
  receiveReturn,
  rejectReturn,
  restockReturn,
} from '@/api/adminReturns'
import { USE_MOCKS } from '@/api/client'
import { Button } from '@/components/ui/Button'
import { Input } from '@/components/ui/Input'
import { EmptyState, ErrorState, LoadingSpinner } from '@/components/ui/Feedback'
import { AdminHeading, AdminPanel, AdminTable } from './components'
import { useAdminStaff } from '@/hooks/useAdminOrders'

const STATUS_TABS = ['all', 'PENDING', 'ACCEPTED', 'RECEIVED', 'CLOSED_ELIGIBLE', 'REJECTED', 'CANCELLED'] as const

export function AdminReturns() {
  const { t } = useTranslation()
  const client = useQueryClient()
  const staffQuery = useAdminStaff()
  const permissions = staffQuery.data?.capabilities.permissions ?? []
  const isAdmin = staffQuery.data?.capabilities.is_administrator ?? false
  const canManage = isAdmin || permissions.includes('orders.returns.manage')

  const [page, setPage] = useState(1)
  const [status, setStatus] = useState<(typeof STATUS_TABS)[number]>('all')
  const [search, setSearch] = useState('')
  const [selectedId, setSelectedId] = useState<string | null>(null)
  const [rejectReason, setRejectReason] = useState('')
  const [inspectCondition, setInspectCondition] = useState('GOOD')
  const [inspectNotes, setInspectNotes] = useState('')
  const [shippingMethod, setShippingMethod] = useState('courier_pickup')
  const [flash, setFlash] = useState<string | null>(null)

  const listParams = useMemo(
    () => ({
      page,
      per_page: 15,
      q: search.trim() || undefined,
      status: status === 'all' ? undefined : status,
    }),
    [page, search, status],
  )

  const statsQuery = useQuery({
    queryKey: ['admin', 'returns', 'stats'],
    queryFn: fetchReturnStats,
    enabled: !USE_MOCKS && canManage,
  })

  const listQuery = useQuery({
    queryKey: ['admin', 'returns', 'list', listParams],
    queryFn: () => fetchAdminReturnsPage(listParams),
    enabled: !USE_MOCKS && canManage,
  })

  const detailQuery = useQuery({
    queryKey: ['admin', 'returns', 'detail', selectedId],
    queryFn: () => fetchAdminReturnDetail(selectedId!),
    enabled: Boolean(selectedId) && !USE_MOCKS,
  })

  const invalidate = () => {
    void client.invalidateQueries({ queryKey: ['admin', 'returns'] })
  }

  const actionMutation = useMutation({
    mutationFn: async (action: { type: string; id: string }) => {
      if (action.type === 'accept') return acceptReturn(action.id, shippingMethod)
      if (action.type === 'reject') return rejectReturn(action.id, rejectReason)
      if (action.type === 'receive') return receiveReturn(action.id)
      if (action.type === 'inspect') {
        return inspectReturn(action.id, { condition: inspectCondition, notes: inspectNotes || undefined })
      }
      if (action.type === 'restock') return restockReturn(action.id)
      throw new Error('unknown-action')
    },
    onSuccess: () => {
      setFlash(t('common.save', { defaultValue: 'Enregistré' }))
      invalidate()
      if (selectedId) void detailQuery.refetch()
    },
    onError: (error: Error) => setFlash(error.message),
  })

  if (USE_MOCKS) {
    return (
      <EmptyState
        title={t('admin.returnsRequiresApi', { defaultValue: 'Retours — mode API requis' })}
        className="border-white/10 bg-[#211814] text-[#e7dccb]"
      />
    )
  }

  if (!canManage) {
    return (
      <EmptyState
        title={t('errors.forbiddenTitle', { defaultValue: 'Accès refusé' })}
        className="border-white/10 bg-[#211814] text-[#e7dccb]"
      />
    )
  }

  if (listQuery.isLoading && !listQuery.data) {
    return (
      <div className="flex justify-center py-20">
        <LoadingSpinner label={t('common.loading')} className="text-[#e7dccb]/70" />
      </div>
    )
  }

  if (listQuery.isError) {
    return <ErrorState onRetry={() => void listQuery.refetch()} className="border-white/10 bg-[#211814] text-[#e7dccb]" />
  }

  const rows = listQuery.data?.items ?? []
  const meta = listQuery.data?.meta
  const stats = statsQuery.data?.by_status ?? {}

  return (
    <>
      <AdminHeading
        title={t('admin.returns', { defaultValue: 'Retours' })}
        subtitle={`${statsQuery.data?.total ?? rows.length} ${t('admin.requests', { defaultValue: 'demandes' })}`}
      />

      <div className="mb-6 grid gap-3 sm:grid-cols-4">
        {['PENDING', 'ACCEPTED', 'RECEIVED', 'REJECTED'].map((key) => (
          <div key={key} className="rounded-lg border border-white/8 bg-[#1a1210] p-4 text-center">
            <p className="text-[10px] uppercase tracking-[0.14em] text-[#e7dccb]/45">{key}</p>
            <p className="mt-1 font-display text-2xl text-gold">{stats[key] ?? 0}</p>
          </div>
        ))}
      </div>

      <AdminPanel>
        <div className="mb-4 flex flex-wrap gap-2">
          {STATUS_TABS.map((tab) => (
            <button
              key={tab}
              type="button"
              onClick={() => {
                setStatus(tab)
                setPage(1)
              }}
              className={`rounded-full px-3 py-1 text-[10px] uppercase tracking-[0.12em] ${
                status === tab ? 'bg-gold/20 text-gold' : 'text-[#e7dccb]/50 hover:text-[#e7dccb]'
              }`}
            >
              {tab}
            </button>
          ))}
        </div>
        <Input
          value={search}
          onChange={(e) => setSearch(e.target.value)}
          placeholder={t('admin.searchOrderOrEmail', { defaultValue: 'N° commande ou e-mail' })}
          className="mb-4 border-white/10 bg-[#211814] text-[#e7dccb]"
        />

        <AdminTable headers={[t('admin.order', { defaultValue: 'Commande' }), t('common.status'), t('common.date')]}>
          {rows.map((row) => (
            <tr
              key={row.id}
              className="cursor-pointer hover:bg-white/5"
              onClick={() => setSelectedId(row.id)}
            >
              <td className="py-3 text-[#e7dccb]">#{row.order_number}</td>
              <td className="py-3 text-[#e7dccb]/70">{row.status}</td>
              <td className="py-3 text-[#e7dccb]/50">{row.created_at?.slice(0, 10)}</td>
            </tr>
          ))}
        </AdminTable>

        {(meta?.last_page ?? 1) > 1 && (
          <div className="mt-4 flex justify-center gap-3">
            <Button variant="outline" size="sm" disabled={page <= 1} onClick={() => setPage((p) => p - 1)}>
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
        <div className="fixed inset-0 z-50 flex justify-end bg-black/50" role="dialog" aria-modal="true">
          <button type="button" className="flex-1" aria-label="close" onClick={() => setSelectedId(null)} />
          <aside className="h-full w-full max-w-lg overflow-y-auto border-l border-white/10 bg-[#17110e] p-6">
            {detailQuery.isLoading && <LoadingSpinner className="text-[#e7dccb]/70" />}
            {detailQuery.data && (
              <div className="space-y-4 text-sm text-[#e7dccb]/80">
                <header className="flex items-start justify-between">
                  <div>
                    <h2 className="font-display text-xl text-[#e7dccb]">#{detailQuery.data.return.order_number}</h2>
                    <p className="text-xs text-[#e7dccb]/50">{detailQuery.data.return.status}</p>
                  </div>
                  <button type="button" onClick={() => setSelectedId(null)} aria-label={t('common.close')}>
                    <FiX />
                  </button>
                </header>
                <p>{detailQuery.data.return.reason}</p>
                <ul className="space-y-1">
                  {detailQuery.data.return.items?.map((item) => (
                    <li key={item.order_item_id}>
                      {item.quantity}× {item.name ?? item.order_item_id}
                    </li>
                  ))}
                </ul>

                {detailQuery.data.refund_eligibility && (
                  <div className="rounded border border-white/10 p-3 text-xs">
                    <p>
                      {t('admin.refundEligible', { defaultValue: 'Éligible remboursement intégral' })}:{' '}
                      {detailQuery.data.refund_eligibility.can_execute_full_refund ? t('common.yes') : t('common.no')}
                    </p>
                    {detailQuery.data.refund_eligibility.blocking_reasons.length > 0 && (
                      <p className="mt-1 text-[#e08b76]">
                        {detailQuery.data.refund_eligibility.blocking_reasons.join(', ')}
                      </p>
                    )}
                  </div>
                )}

                {detailQuery.data.return.status === 'PENDING' && (
                  <div className="space-y-2">
                    <select
                      value={shippingMethod}
                      onChange={(e) => setShippingMethod(e.target.value)}
                      className="w-full rounded border border-white/10 bg-[#211814] px-3 py-2"
                    >
                      <option value="courier_pickup">courier_pickup</option>
                      <option value="drop_off">drop_off</option>
                    </select>
                    <Button size="sm" onClick={() => actionMutation.mutate({ type: 'accept', id: selectedId })}>
                      {t('admin.acceptReturn', { defaultValue: 'Accepter' })}
                    </Button>
                    <Input
                      value={rejectReason}
                      onChange={(e) => setRejectReason(e.target.value)}
                      placeholder={t('admin.rejectReason', { defaultValue: 'Motif de rejet' })}
                      className="border-white/10 bg-[#211814] text-[#e7dccb]"
                    />
                    <Button
                      size="sm"
                      variant="outline"
                      disabled={rejectReason.trim().length < 5}
                      onClick={() => actionMutation.mutate({ type: 'reject', id: selectedId })}
                    >
                      {t('admin.rejectReturn', { defaultValue: 'Rejeter' })}
                    </Button>
                  </div>
                )}

                {['ACCEPTED', 'IN_TRANSIT'].includes(detailQuery.data.return.status) && (
                  <Button size="sm" onClick={() => actionMutation.mutate({ type: 'receive', id: selectedId })}>
                    {t('admin.markReceived', { defaultValue: 'Colis reçu' })}
                  </Button>
                )}

                {detailQuery.data.return.status === 'RECEIVED' && (
                  <div className="space-y-2">
                    <select
                      value={inspectCondition}
                      onChange={(e) => setInspectCondition(e.target.value)}
                      className="w-full rounded border border-white/10 bg-[#211814] px-3 py-2"
                    >
                      {['UNOPENED', 'GOOD', 'DAMAGED', 'USED', 'INCOMPLETE'].map((c) => (
                        <option key={c} value={c}>
                          {c}
                        </option>
                      ))}
                    </select>
                    <Input
                      value={inspectNotes}
                      onChange={(e) => setInspectNotes(e.target.value)}
                      placeholder={t('admin.inspectNotes', { defaultValue: 'Notes inspection' })}
                      className="border-white/10 bg-[#211814] text-[#e7dccb]"
                    />
                    <Button size="sm" onClick={() => actionMutation.mutate({ type: 'inspect', id: selectedId })}>
                      {t('admin.recordInspection', { defaultValue: 'Enregistrer inspection' })}
                    </Button>
                  </div>
                )}

                {detailQuery.data.return.status === 'CLOSED_ELIGIBLE' && (
                  <Button size="sm" variant="outline" onClick={() => actionMutation.mutate({ type: 'restock', id: selectedId })}>
                    {t('admin.restockExplicit', { defaultValue: 'Restock explicite' })}
                  </Button>
                )}

                {detailQuery.data.appeals?.length > 0 && (
                  <div>
                    <h3 className="text-[10px] uppercase tracking-[0.14em] text-[#e7dccb]/45">Appeals</h3>
                    {detailQuery.data.appeals.map((appeal) => (
                      <AppealRow
                        key={appeal.id}
                        appeal={appeal}
                        onApprove={() => void approveReturnAppeal(appeal.id).then(invalidate)}
                      />
                    ))}
                  </div>
                )}

                {detailQuery.data.audit?.length > 0 && (
                  <ul className="max-h-40 space-y-1 overflow-y-auto text-[10px] text-[#e7dccb]/45">
                    {detailQuery.data.audit.map((entry, index) => (
                      <li key={`${entry.action}-${index}`}>
                        {entry.occurred_at?.slice(0, 16)} — {entry.action}
                      </li>
                    ))}
                  </ul>
                )}
                {flash && <p className="text-xs text-gold">{flash}</p>}
              </div>
            )}
          </aside>
        </div>
      )}
    </>
  )
}

function AppealRow({ appeal, onApprove }: { appeal: { id: number; status: string; body: string }; onApprove: () => void }) {
  if (appeal.status !== 'PENDING') {
    return (
      <p className="text-xs">
        #{appeal.id} — {appeal.status}
      </p>
    )
  }
  return (
    <div className="mt-2 rounded border border-white/10 p-2 text-xs">
      <p>{appeal.body}</p>
      <Button size="sm" className="mt-2" onClick={onApprove}>
        Approuver appel
      </Button>
    </div>
  )
}

export default AdminReturns