import { useState } from 'react'
import { Link } from 'react-router-dom'
import { useQuery, useMutation, useQueryClient } from '@tanstack/react-query'
import { useTranslation } from 'react-i18next'
import { USE_MOCKS } from '@/api/client'
import {
  cancelReturnRequest,
  createAppeal,
  fetchMyReturnRequests,
  fetchReturnRequest,
  type ReturnRequest,
} from '@/api/returns'
import { Button } from '@/components/ui/Button'
import { Card, CardHeader } from '@/components/ui/Card'
import { EmptyState, ErrorState, LoadingSpinner } from '@/components/ui/Feedback'

export function ReturnsHistory() {
  const { t } = useTranslation()
  const client = useQueryClient()
  const [selectedId, setSelectedId] = useState<string | null>(null)
  const [appealBody, setAppealBody] = useState('')

  const listQuery = useQuery({
    queryKey: ['account', 'returns'],
    queryFn: fetchMyReturnRequests,
    enabled: !USE_MOCKS,
  })

  const detailQuery = useQuery({
    queryKey: ['account', 'returns', selectedId],
    queryFn: () => fetchReturnRequest(selectedId!),
    enabled: Boolean(selectedId) && !USE_MOCKS,
  })

  const cancelMutation = useMutation({
    mutationFn: (id: string) => cancelReturnRequest(id),
    onSuccess: () => void client.invalidateQueries({ queryKey: ['account', 'returns'] }),
  })

  const appealMutation = useMutation({
    mutationFn: ({ id, body }: { id: string; body: string }) => createAppeal(id, body),
    onSuccess: () => {
      setAppealBody('')
      void client.invalidateQueries({ queryKey: ['account', 'returns'] })
    },
  })

  if (USE_MOCKS) {
    return (
      <EmptyState
        title={t('returns.historyUnavailable', { defaultValue: 'Historique disponible avec l’API.' })}
      />
    )
  }

  if (listQuery.isLoading) return <LoadingSpinner />
  if (listQuery.isError) return <ErrorState onRetry={() => void listQuery.refetch()} />

  const rows = listQuery.data ?? []

  return (
    <div className="space-y-6">
      <header>
        <h1 className="font-display text-3xl">{t('returns.historyTitle', { defaultValue: 'Mes retours' })}</h1>
        <p className="mt-1.5 text-sm text-muted">
          {t('returns.historySubtitle', {
            defaultValue: 'Suivez vos demandes et les décisions après inspection.',
          })}
        </p>
      </header>

      {rows.length === 0 ? (
        <EmptyState
          title={t('returns.empty', { defaultValue: 'Aucune demande de retour' })}
          action={
            <Link to="/compte/commandes" className="text-sm text-amber hover:text-gold">
              {t('account.orders')}
            </Link>
          }
        />
      ) : (
        <ul className="space-y-3">
          {rows.map((row) => (
            <li key={row.id}>
              <button
                type="button"
                onClick={() => setSelectedId(row.id === selectedId ? null : row.id)}
                className="w-full rounded-lg border border-line bg-white p-4 text-start transition hover:border-gold/40"
              >
                <ReturnRowSummary row={row} />
              </button>
              {selectedId === row.id && detailQuery.data && (
                <Card className="mt-2 border-gold/20">
                  <CardHeader title={t('returns.details', { defaultValue: 'Détail' })} />
                  <p className="text-sm text-muted">{detailQuery.data.reason}</p>
                  {detailQuery.data.rejection_reason && (
                    <p className="mt-2 text-sm text-amber">{detailQuery.data.rejection_reason}</p>
                  )}
                  {detailQuery.data.inspection?.condition && (
                    <p className="mt-2 text-xs uppercase tracking-[0.12em] text-muted">
                      {t('returns.inspection', { defaultValue: 'Inspection' })}: {detailQuery.data.inspection.condition}
                    </p>
                  )}
                  {detailQuery.data.status === 'PENDING' && (
                    <Button
                      className="mt-4"
                      size="sm"
                      variant="outline"
                      loading={cancelMutation.isPending}
                      onClick={() => cancelMutation.mutate(row.id)}
                    >
                      {t('returns.cancelRequest', { defaultValue: 'Annuler la demande' })}
                    </Button>
                  )}
                  {detailQuery.data.status === 'REJECTED' && (
                    <div className="mt-4 space-y-2">
                      <textarea
                        value={appealBody}
                        onChange={(e) => setAppealBody(e.target.value)}
                        rows={3}
                        className="w-full rounded-md border border-line px-3 py-2 text-sm"
                        placeholder={t('returns.appealPlaceholder', { defaultValue: 'Motif d’appel (20 car. min.)' })}
                      />
                      <Button
                        size="sm"
                        disabled={appealBody.trim().length < 20}
                        loading={appealMutation.isPending}
                        onClick={() => appealMutation.mutate({ id: row.id, body: appealBody.trim() })}
                      >
                        {t('returns.submitAppeal', { defaultValue: 'Faire appel' })}
                      </Button>
                    </div>
                  )}
                </Card>
              )}
            </li>
          ))}
        </ul>
      )}
    </div>
  )
}

function ReturnRowSummary({ row }: { row: ReturnRequest }) {
  return (
    <div className="flex flex-wrap items-center justify-between gap-2">
      <div>
        <p className="font-display text-sm">#{row.order_number}</p>
        <p className="text-[10px] uppercase tracking-[0.14em] text-muted">{row.status}</p>
      </div>
      <p className="text-xs text-muted">{row.created_at?.slice(0, 10)}</p>
    </div>
  )
}

export default ReturnsHistory