import { apiGet, apiGetPaginated, apiPatch, type PaginationMeta } from './http'
import type { AdminOrderDetail, AdminOrderListParams, AdminOrderSummary } from './adminOrderTypes'

export async function fetchAdminOrdersPage(
  params: AdminOrderListParams = {},
): Promise<{ items: AdminOrderSummary[]; meta: PaginationMeta }> {
  return apiGetPaginated<AdminOrderSummary>('/admin/orders', { params })
}

export async function fetchAdminOrderDetail(uuid: string): Promise<AdminOrderDetail> {
  return apiGet<AdminOrderDetail>(`/admin/orders/${uuid}`)
}

export async function patchAdminOrderStatus(
  uuid: string,
  body: { status: string; comment?: string },
): Promise<AdminOrderDetail> {
  return apiPatch<AdminOrderDetail>(`/admin/orders/${uuid}/status`, body)
}

export async function patchAdminOrderShipping(
  uuid: string,
  body: {
    carrier?: string
    tracking_number?: string
    tracking_url?: string
    shipment_status?: string
  },
): Promise<AdminOrderDetail> {
  return apiPatch<AdminOrderDetail>(`/admin/orders/${uuid}/shipping`, body)
}