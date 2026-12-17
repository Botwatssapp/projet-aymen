import { useState } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { useTranslation } from 'react-i18next'
import { USE_MOCKS } from '@/api/client'
import { adjustInventory, fetchInventoryPage, fetchVariantMovements } from '@/api/adminInventory'
import { Button } from '@/components/ui/Button'
import { Input } from '@/components/ui/Input'
import { EmptyState, ErrorState, LoadingSpinner } from '@/components/ui/Feedback'
import { AdminHeading, AdminPanel, AdminTable } from './components'
import { useAdminStaff } from '@/hooks/useAdminOrders'

export function AdminInventory() {
  const { t } = useTranslation()
  const client = useQueryClient()
  const staffQuery = useAdminStaff()
  const permissions = staffQuery.data?.capabilities.permissions ?? []
  const isAdmin = staffQuery.data?.capabilities.is_administrator ?? false
  const canView = isAdmin || permissions.includes('inventory.view') || permissions.includes('catalog.view')
  const canAdjust = isAdmin || permissions.includes('inventory.manage') || permissions.includes('catalog.manage')

  const [page, setPage] = useState(1)
  const [search, setSearch] = useState('')
  const [selectedVariant, setSelectedVariant] = useState<string | null>(null)
  const [delta, setDelta] = useState('')
  const [reason, setReason] = useState('')
  const [confirm, setConfirm] = useState(false)

  const listQuery = useQuery({
    queryKey: ['admin', 'inventory', page, search],
    queryFn: () => fetchInventoryPage({ page, q: search || undefined }),
    enabled: !USE_MOCKS && canView,
  })

  const movementsQuery = useQuery({
    queryKey: ['admin', 'inventory', 'movements', selectedVariant],
    queryFn: () => fetchVariantMovements(selectedVariant!),
    enabled: Boolean(selectedVariant) && !USE_MOCKS,
  })

  const adjustMutation = useMutation({
    mutationFn: () => adjustInventory(selectedVariant!, Number(delta), reason.trim()),
    onSuccess: () => {
      setDelta('')
      setReason('')
      setConfirm(false)
      void client.invalidateQueries({ queryKey: ['admin', 'inventory'] })
    },
  })

  if (USE_MOCKS || !canView) {
    return (
      <EmptyState
        title={t('admin.inventoryUnavailable', { defaultValue: 'Inventaire — API requise' })}
        className="border-white/10 bg-[#211814] text-[#e7dccb]"
      />
    )
  }

  if (listQuery.isLoading) {
    return (
      <div className="flex justify-center py-20">
        <LoadingSpinner className="text-[#e7dccb]/70" />
      </div>
    )
  }

  if (listQuery.isError) {
    return <ErrorState onRetry={() => void listQuery.refetch()} className="border-white/10 bg-[#211814] text-[#e7dccb]" />
  }

  const rows = listQuery.data?.items ?? []
  const meta = listQuery.data?.meta
  const lastPage = meta?.last_page ?? 1

  return (
    <>
      <AdminHeading title={t('admin.inventory', { defaultValue: 'Inventaire' })} />
      <AdminPanel>
        <Input
          value={search}
          onChange={(e) => setSearch(e.target.value)}
          placeholder={t('shop.searchPlaceholder')}
          className="mb-4 border-white/10 bg-[#211814] text-[#e7dccb]"
        />
        <AdminTable
          headers={[
            t('admin.product'),
            'SKU',
            t('admin.available', { defaultValue: 'Dispo' }),
            t('admin.reserved', { defaultValue: 'Réservé' }),
            t('admin.onHand', { defaultValue: 'Stock' }),
          ]}
        >
          {rows.map((variant) => (
            <tr
              key={variant.id}
              className="cursor-pointer hover:bg-white/5"
              onClick={() => setSelectedVariant(variant.id)}
            >
              <td className="py-3 text-[#e7dccb]">{variant.label}</td>
              <td className="py-3 text-[#e7dccb]/60">{variant.sku}</td>
              <td className="py-3 text-[#8dc194]">{variant.inventory?.available ?? '—'}</td>
              <td className="py-3 text-[#e7dccb]/50">{variant.inventory?.reserved ?? '—'}</td>
              <td className="py-3">{variant.inventory?.quantity ?? '—'}</td>
            </tr>
          ))}
        </AdminTable>
        {lastPage > 1 && (
          <div className="mt-4 flex items-center justify-end gap-2">
            <Button
              size="sm"
              variant="outline"
              disabled={page <= 1}
              onClick={() => setPage((p) => Math.max(1, p - 1))}
            >
              {t('common.previous', { defaultValue: 'Précédent' })}
            </Button>
            <span className="text-[10px] text-[#e7dccb]/45">
              {page} / {lastPage}
            </span>
            <Button
              size="sm"
              variant="outline"
              disabled={page >= lastPage}
              onClick={() => setPage((p) => p + 1)}
            >
              {t('common.next', { defaultValue: 'Suivant' })}
            </Button>
          </div>
        )}
      </AdminPanel>

      {selectedVariant && canAdjust && (
        <div className="mt-6">
        <AdminPanel>
          <h2 className="mb-3 text-sm uppercase tracking-[0.14em] text-[#e7dccb]/50">
            {t('admin.manualAdjustment', { defaultValue: 'Ajustement manuel' })}
          </h2>
          <div className="grid gap-3 sm:grid-cols-3">
            <Input
              type="number"
              value={delta}
              onChange={(e) => setDelta(e.target.value)}
              placeholder="+ / -"
              className="border-white/10 bg-[#211814] text-[#e7dccb]"
            />
            <Input
              value={reason}
              onChange={(e) => setReason(e.target.value)}
              placeholder={t('admin.adjustReason', { defaultValue: 'Motif obligatoire' })}
              className="border-white/10 bg-[#211814] text-[#e7dccb] sm:col-span-2"
            />
          </div>
          <Button
            className="mt-3"
            size="sm"
            variant={confirm ? 'primary' : 'outline'}
            disabled={!delta || reason.trim().length < 3 || adjustMutation.isPending}
            onClick={() => {
              if (!confirm) {
                setConfirm(true)
                return
              }
              adjustMutation.mutate()
            }}
          >
            {confirm
              ? t('admin.confirmAdjust', { defaultValue: 'Confirmer l’ajustement' })
              : t('admin.previewAdjust', { defaultValue: 'Préparer ajustement' })}
          </Button>

          {movementsQuery.data?.items && (
            <ul className="mt-4 max-h-40 space-y-1 overflow-y-auto text-[10px] text-[#e7dccb]/45">
              {movementsQuery.data.items.map((move) => (
                <li key={move.id}>
                  {move.created_at?.slice(0, 16)} — {move.type} {move.quantity} → {move.quantity_after}
                  {move.reason ? ` (${move.reason})` : ''}
                </li>
              ))}
            </ul>
          )}
        </AdminPanel>
        </div>
      )}
    </>
  )
}

export default AdminInventory