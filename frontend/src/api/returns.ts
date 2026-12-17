import { apiGet, apiGetPaginated, apiPost } from './http'

export interface ReturnRequest {
  id: string
  order_id?: string
  order_number?: string
  status: string
  reason: string
  rejection_reason?: string | null
  delivery_deadline_at?: string | null
  shipping_method?: string | null
  created_at?: string
  items?: { order_item_id: number; quantity: number; name?: string | null; sku?: string | null }[]
  inspection?: { condition: string; inspected_at?: string | null } | null
}

export async function createReturnRequest(
  orderIdentifier: string,
  payload: { reason: string; shipping_method?: string },
): Promise<ReturnRequest> {
  return apiPost<ReturnRequest>(`/orders/${orderIdentifier}/return-requests`, payload)
}

export async function cancelReturnRequest(uuid: string): Promise<ReturnRequest> {
  return apiPost<ReturnRequest>(`/account/return-requests/${uuid}/cancel`, {})
}

export async function fetchMyReturnRequests(): Promise<ReturnRequest[]> {
  const { items } = await apiGetPaginated<ReturnRequest>('/account/return-requests')
  return items
}

export interface ReturnAppeal {
  id: number
  status: string
  body: string
  reviewed_at?: string | null
  decision_comment?: string | null
  created_at?: string
}

export interface ReturnRequestDetail extends ReturnRequest {
  appeals?: ReturnAppeal[]
}

export async function createAppeal(uuid: string, body: string): Promise<void> {
  await apiPost(`/account/return-requests/${uuid}/appeal`, { body })
}

export async function fetchReturnRequest(uuid: string): Promise<ReturnRequestDetail> {
  const payload = await apiGet<{ return: ReturnRequest; appeals: ReturnAppeal[] }>(
    `/account/return-requests/${uuid}`,
  )
  return { ...payload.return, appeals: payload.appeals }
}