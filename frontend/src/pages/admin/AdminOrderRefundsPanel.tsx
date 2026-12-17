import { useState } from 'react'
import { useTranslation } from 'react-i18next'
import { useQuery, useQueryClient } from '@tanstack/react-query'
import { Button } from '@/components/ui/Button'
import { Input } from '@/components/ui/Input'
import { LoadingSpinner } from '@/components/ui/Feedback'
import { formatPrice } from '@/lib/utils'
import {
  approveReconciliation,
  executePostReturnManualRefund,
  executePreShipmentManualRefund,
  fetchOrderFinancialContext,
  fetchOrderRefunds,
  fetchRefundEligibility,
  proposeReconciliation,
} from '@/api/adminRefunds'

export function AdminOrderRefundsPanel({ orderUuid, canRefund }: { orderUuid: string; canRefund: boolean }) {
  const { t } = useTranslation()
  const client = useQueryClient()
  const [notes, setNotes] = useState('')
  const [busy, setBusy] = useState(false)
  const [flash, setFlash] = useState<string | null>(null)
  const [externalRef, setExternalRef] = useState('')
  const [refundReason, setRefundReason] = useState('')
  const [refundConfirm, setRefundConfirm] = useState(false)
  const [refundMode, setRefundMode] = useState<'post_return' | 'pre_shipment'>('post_return')

  const financialQuery = useQuery({
    queryKey: ['admin', 'financial', orderUuid],
    queryFn: () => fetchOrderFinancialContext(orderUuid),
    enabled: canRefund,
  })

  const refundsQuery = useQuery({
    queryKey: ['admin', 'refunds', orderUuid],
    queryFn: () => fetchOrderRefunds(orderUuid),
    enabled: canRefund,
  })

  const eligibilityQuery = useQuery({
    queryKey: ['admin', 'refund-eligibility', orderUuid],
    queryFn: () => fetchRefundEligibility(orderUuid),
    enabled: canRefund,
  })

  if (!canRefund) return null

  if (financialQuery.isLoading || refundsQuery.isLoading) {
    return (
      <section className="py-4">
        <LoadingSpinner label={t('common.loading')} className="text-[#e7dccb]/70" />
      </section>
    )
  }

  const financial = financialQuery.data
  const refunds = refundsQuery.data ?? []

  const runPropose = async () => {
    setBusy(true)
    setFlash(null)
    try {
      await proposeReconciliation(orderUuid, { notes: notes || undefined })
      setFlash(t('admin.reconciliationProposed', { defaultValue: 'Proposition enregistrée.' }))
      await client.invalidateQueries({ queryKey: ['admin', 'financial', orderUuid] })
    } catch (error) {
      setFlash(error instanceof Error ? error.message : t('errors.serverTitle'))
    } finally {
      setBusy(false)
    }
  }

  const runApprove = async () => {
    setBusy(true)
    setFlash(null)
    try {
      await approveReconciliation(orderUuid, { notes: notes || undefined })
      setFlash(t('admin.reconciliationApproved', { defaultValue: 'Dossier approuvé.' }))
      await client.invalidateQueries({ queryKey: ['admin', 'financial', orderUuid] })
    } catch (error) {
      setFlash(error instanceof Error ? error.message : t('errors.serverTitle'))
    } finally {
      setBusy(false)
    }
  }

  return (
    <section className="space-y-3 rounded-lg border border-white/8 bg-[#1a1210] p-4">
      <h3 className="text-[10px] uppercase tracking-[0.16em] text-[#e7dccb]/45">
        {t('admin.refundsTitle', { defaultValue: 'Remboursements & réconciliation' })}
      </h3>

      {financial && (
        <dl className="grid gap-1 text-xs text-[#e7dccb]/65">
          <div>
            {t('admin.financialReconciled', { defaultValue: 'Cohérence financière' })}:{' '}
            <strong>{financial.is_reconciled ? t('common.yes', { defaultValue: 'Oui' }) : t('common.no', { defaultValue: 'Non' })}</strong>
          </div>
          {financial.refund_blocked_until_reconciliation && (
            <p className="text-[#e08b76]">
              {t('admin.refundBlockedReconciliation', {
                defaultValue: 'Remboursement bloqué tant que la réconciliation ODR-2 n’est pas approuvée.',
              })}
            </p>
          )}
          <div>
            paid_total: {financial.paid_total_minor / 100} · capture: {financial.open_captured_minor / 100}
          </div>
        </dl>
      )}

      {refunds.length > 0 && (
        <ul className="space-y-2 text-xs text-[#e7dccb]/70">
          {refunds.map((row) => (
            <li key={row.id} className="flex justify-between gap-2 border-b border-white/5 pb-2">
              <span>{row.status}</span>
              <span>{formatPrice(row.amount, row.currency === 'EUR' ? 'EUR' : 'MAD')}</span>
            </li>
          ))}
        </ul>
      )}

      {financial && !financial.is_reconciled && (
        <div className="space-y-2">
          <Input
            value={notes}
            onChange={(e) => setNotes(e.target.value)}
            placeholder={t('admin.reconciliationNotes', { defaultValue: 'Notes / preuves PSP' })}
            className="border-white/10 bg-[#211814] text-[#e7dccb]"
          />
          <div className="flex flex-wrap gap-2">
            <Button size="sm" variant="outline" disabled={busy} onClick={() => void runPropose()}>
              {t('admin.proposeReconciliation', { defaultValue: 'Proposer réconciliation' })}
            </Button>
            <Button size="sm" disabled={busy} onClick={() => void runApprove()}>
              {t('admin.approveReconciliation', { defaultValue: 'Valider (2e reviewer)' })}
            </Button>
          </div>
        </div>
      )}

      {eligibilityQuery.data && (
        <div className="rounded border border-white/10 p-3 text-xs text-[#e7dccb]/70">
          <p>
            {t('admin.refundableAmount', { defaultValue: 'Montant remboursable (serveur)' })}:{' '}
            {(eligibilityQuery.data.refundable_minor / 100).toFixed(2)} {eligibilityQuery.data.currency}
          </p>
          {eligibilityQuery.data.post_return.blocking_reasons.length > 0 && (
            <p className="mt-1 text-[#e08b76]">
              {eligibilityQuery.data.post_return.blocking_reasons.join(', ')}
            </p>
          )}
        </div>
      )}

      <div className="space-y-2 border-t border-white/10 pt-3">
        <p className="text-[10px] uppercase tracking-[0.14em] text-[#e08b76]">
          {t('admin.manualRefundWarning', {
            defaultValue: 'Enregistrement manuel : le remboursement externe doit déjà être effectué.',
          })}
        </p>
        <select
          value={refundMode}
          onChange={(e) => setRefundMode(e.target.value as 'post_return' | 'pre_shipment')}
          className="w-full rounded border border-white/10 bg-[#211814] px-3 py-2 text-xs text-[#e7dccb]"
        >
          <option value="post_return">post_return_full</option>
          <option value="pre_shipment">pre_shipment</option>
        </select>
        <Input
          value={externalRef}
          onChange={(e) => setExternalRef(e.target.value)}
          placeholder={t('admin.externalReference', { defaultValue: 'Référence externe (obligatoire)' })}
          className="border-white/10 bg-[#211814] text-[#e7dccb]"
        />
        <Input
          value={refundReason}
          onChange={(e) => setRefundReason(e.target.value)}
          placeholder={t('admin.refundReason', { defaultValue: 'Motif' })}
          className="border-white/10 bg-[#211814] text-[#e7dccb]"
        />
        <Button
          size="sm"
          variant={refundConfirm ? 'primary' : 'outline'}
          disabled={busy || externalRef.trim().length < 3}
          onClick={() => {
            if (!refundConfirm) {
              setRefundConfirm(true)
              return
            }
            void (async () => {
              setBusy(true)
              setFlash(null)
              try {
                const payload = {
                  channel: 'manual',
                  external_reference: externalRef.trim(),
                  reason: refundReason || undefined,
                  gateway_payload: { recorded_via: 'admin_ui', at: new Date().toISOString() },
                }
                const key = `manual-${orderUuid}-${Date.now()}`
                if (refundMode === 'pre_shipment') {
                  await executePreShipmentManualRefund(orderUuid, payload, key)
                } else {
                  await executePostReturnManualRefund(orderUuid, payload, key)
                }
                setFlash(t('admin.refundRecorded', { defaultValue: 'Remboursement enregistré.' }))
                setRefundConfirm(false)
                await client.invalidateQueries({ queryKey: ['admin', 'refunds', orderUuid] })
                await client.invalidateQueries({ queryKey: ['admin', 'financial', orderUuid] })
              } catch (error) {
                setFlash(error instanceof Error ? error.message : t('errors.serverTitle'))
                setRefundConfirm(false)
              } finally {
                setBusy(false)
              }
            })()
          }}
        >
          {refundConfirm
            ? t('admin.confirmManualRefund', { defaultValue: 'Confirmer l’enregistrement' })
            : t('admin.recordManualRefund', { defaultValue: 'Enregistrer remboursement manuel' })}
        </Button>
      </div>

      {flash && <p className="text-xs text-gold">{flash}</p>}
    </section>
  )
}