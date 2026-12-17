import { apiGet, apiPost } from './http'

export interface AdminRefundRow {
  id: string
  status: string
  amount: number
  currency: string
  channel?: string
  refund_context?: string
  confirmed_at?: string | null
  failure_code?: string | null
  failure_message?: string | null
}

export interface AdminFinancialContext {
  is_reconciled: boolean
  paid_total_minor: number
  open_captured_minor: number
  successful_capture_minor: number
  refunded_total_minor: number
  reconciliation_dossier_approved: boolean
  refund_blocked_until_reconciliation: boolean
}

export async function fetchOrderRefunds(orderUuid: string): Promise<AdminRefundRow[]> {
  return apiGet<AdminRefundRow[]>(`/admin/orders/${orderUuid}/refunds`)
}

export async function fetchOrderFinancialContext(orderUuid: string): Promise<AdminFinancialContext> {
  return apiGet<AdminFinancialContext>(`/admin/orders/${orderUuid}/financial-context`)
}

export async function proposeReconciliation(
  orderUuid: string,
  payload: { notes?: string; paid_total_after?: number },
): Promise<void> {
  await apiPost(`/admin/orders/${orderUuid}/reconciliation/propose`, payload)
}

export async function approveReconciliation(orderUuid: string, payload: { notes?: string }): Promise<void> {
  await apiPost(`/admin/orders/${orderUuid}/reconciliation/approve`, payload)
}

export interface RefundEligibility {
  currency: string
  full_refund_minor: number
  refundable_minor: number
  full_amount_available: boolean
  post_return: {
    can_execute: boolean
    blocking_reasons: string[]
  }
}

export async function fetchRefundEligibility(orderUuid: string): Promise<RefundEligibility> {
  return apiGet<RefundEligibility>(`/admin/orders/${orderUuid}/refund-eligibility`)
}

export async function executePostReturnManualRefund(
  orderUuid: string,
  payload: {
    channel: string
    external_reference: string
    reason?: string
    gateway_payload?: Record<string, unknown>
    evidence_media_ids?: string[]
  },
  idempotencyKey: string,
): Promise<AdminRefundRow> {
  return apiPost<AdminRefundRow>(
    `/admin/orders/${orderUuid}/refunds`,
    { ...payload, context: 'post_return_full' },
    { headers: { 'Idempotency-Key': idempotencyKey } },
  )
}

export async function executePreShipmentManualRefund(
  orderUuid: string,
  payload: {
    channel: string
    external_reference: string
    reason?: string
    gateway_payload?: Record<string, unknown>
    evidence_media_ids?: string[]
  },
  idempotencyKey: string,
): Promise<AdminRefundRow> {
  return apiPost<AdminRefundRow>(`/admin/orders/${orderUuid}/pre-shipment-refund`, payload, {
    headers: { 'Idempotency-Key': idempotencyKey },
  })
}