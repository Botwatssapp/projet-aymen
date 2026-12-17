import { apiGet, apiGetPaginated, apiPost } from './http'
import type { ReturnRequest } from './returns'

export interface ReturnStats {
  total: number
  by_status: Record<string, number>
}

export interface ReturnAuditEntry {
  action: string
  actor_type: string | null
  actor_id: number | null
  payload: Record<string, unknown> | null
  occurred_at: string
}

export interface ReturnAppealRow {
  id: number
  status: string
  body: string
  reviewed_at?: string | null
  decision_comment?: string | null
  created_at?: string
}

export interface ReturnDetailPayload {
  return: ReturnRequest & { customer?: { email: string; name: string } }
  audit: ReturnAuditEntry[]
  appeals: ReturnAppealRow[]
  refund_eligibility?: {
    can_execute_full_refund: boolean
    blocking_reasons: string[]
    coverage: Record<string, unknown>
  }
}

export async function fetchReturnStats(): Promise<ReturnStats> {
  return apiGet<ReturnStats>('/admin/return-requests/stats')
}

export async function fetchAdminReturnsPage(params: {
  page?: number
  per_page?: number
  status?: string
  q?: string
  date_from?: string
  date_to?: string
  inspection_condition?: string
}): Promise<{ items: ReturnRequest[]; meta: { current_page: number; last_page?: number; total?: number } }> {
  const { items, meta } = await apiGetPaginated<ReturnRequest>('/admin/return-requests', { params })
  return { items, meta }
}

export async function fetchAdminReturnDetail(uuid: string): Promise<ReturnDetailPayload> {
  return apiGet<ReturnDetailPayload>(`/admin/return-requests/${uuid}`)
}

export async function acceptReturn(uuid: string, shipping_method: string): Promise<ReturnRequest> {
  return apiPost<ReturnRequest>(`/admin/return-requests/${uuid}/accept`, { shipping_method })
}

export async function rejectReturn(uuid: string, rejection_reason: string): Promise<ReturnRequest> {
  return apiPost<ReturnRequest>(`/admin/return-requests/${uuid}/reject`, { rejection_reason })
}

export async function receiveReturn(uuid: string): Promise<ReturnRequest> {
  return apiPost<ReturnRequest>(`/admin/return-requests/${uuid}/receive`, {})
}

export async function inspectReturn(
  uuid: string,
  payload: { condition: string; notes?: string },
): Promise<ReturnRequest> {
  return apiPost<ReturnRequest>(`/admin/return-requests/${uuid}/inspect`, payload)
}

export async function restockReturn(uuid: string): Promise<ReturnRequest> {
  return apiPost<ReturnRequest>(`/admin/return-requests/${uuid}/restock`, {})
}

export async function approveReturnAppeal(appealId: number, decision_comment?: string): Promise<ReturnRequest> {
  return apiPost<ReturnRequest>(`/admin/return-appeals/${appealId}/approve`, { decision_comment })
}