import { apiGetPaginated, apiPost } from './http'

export interface AdminInventoryVariant {
  id: string
  label: string
  sku: string
  is_active?: boolean
  inventory?: { quantity: number; reserved: number; available: number }
}

export interface StockMovementRow {
  id: string
  type: string
  quantity: number
  quantity_after: number
  reason: string | null
  reference_type: string | null
  created_at: string | null
}

export async function fetchInventoryPage(params: {
  page?: number
  per_page?: number
  q?: string
}): Promise<{ items: AdminInventoryVariant[]; meta: { current_page: number; last_page?: number } }> {
  const { items, meta } = await apiGetPaginated<AdminInventoryVariant>('/admin/inventory', { params })
  return { items, meta }
}

export async function fetchVariantMovements(
  variantUuid: string,
  page = 1,
): Promise<{ items: StockMovementRow[]; meta: { current_page: number; last_page?: number } }> {
  const { items, meta } = await apiGetPaginated<StockMovementRow>(
    `/admin/product-variants/${variantUuid}/inventory/movements`,
    { params: { page } },
  )
  return { items, meta }
}

export async function adjustInventory(variantUuid: string, delta: number, reason: string): Promise<void> {
  await apiPost(`/admin/product-variants/${variantUuid}/inventory/adjust`, { delta, reason })
}