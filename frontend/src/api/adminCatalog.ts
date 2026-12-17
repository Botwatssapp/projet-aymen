import { apiClient } from './client'
import { apiGet, apiGetPaginated, apiPatch, apiPost } from './http'
import { unwrapApiData } from './envelope'
import type { ApiEnvelope } from './envelope'

export interface AdminCatalogProduct {
  id: string
  name: string
  slug: string
  sku?: string
  price: number
  currency?: string
  stock_status?: string
  is_featured?: boolean
  is_new?: boolean
  rating_avg?: number
  reviews_count?: number
  categories?: { name: string; slug: string }[]
  default_variant?: { id: string; stock?: number }
}

export async function fetchAdminProductsPage(params: {
  page?: number
  per_page?: number
  q?: string
}): Promise<{ items: AdminCatalogProduct[]; meta: { current_page: number; last_page?: number; total?: number } }> {
  const { items, meta } = await apiGetPaginated<AdminCatalogProduct>('/admin/products', { params })
  return { items, meta }
}

export async function patchAdminProduct(
  uuid: string,
  payload: Partial<{
    name: string
    price: number
    is_published: boolean
    short_description: string
    category_ids: number[]
  }>,
): Promise<AdminCatalogProduct> {
  return apiPatch<AdminCatalogProduct>(`/admin/products/${uuid}`, payload)
}

export interface AdminCategoryRow {
  id: number
  name: string
  slug: string
}

export async function fetchAdminCategories(): Promise<AdminCategoryRow[]> {
  return apiGet<AdminCategoryRow[]>('/admin/categories')
}

export async function uploadAdminMedia(file: File): Promise<{ id: string; url: string }> {
  const form = new FormData()
  form.append('file', file)
  form.append('collection', 'products')
  const { data } = await apiClient.post<ApiEnvelope<{ id: string; url: string }>>('/media', form, {
    headers: { 'Content-Type': 'multipart/form-data' },
  })
  return unwrapApiData(data)
}

export async function createAdminProduct(payload: {
  name: string
  price: number
  is_published?: boolean
  short_description?: string
}): Promise<AdminCatalogProduct> {
  return apiPost<AdminCatalogProduct>('/admin/products', payload)
}

export async function fetchAdminProductDetail(uuid: string): Promise<Record<string, unknown>> {
  return apiGet<Record<string, unknown>>(`/admin/products/${uuid}`)
}

export async function addProductImage(
  productUuid: string,
  payload: { media_id: string; is_primary?: boolean; alt?: string },
): Promise<void> {
  await apiPost(`/admin/products/${productUuid}/images`, payload)
}

export async function createProductVariant(
  productUuid: string,
  payload: { name: string; sku: string; price?: number; is_active?: boolean },
): Promise<{ id: string; label: string; sku: string }> {
  return apiPost(`/admin/products/${productUuid}/variants`, payload)
}

export async function patchProductVariant(
  variantUuid: string,
  payload: Partial<{ name: string; sku: string; price: number; is_active: boolean }>,
): Promise<void> {
  await apiPatch(`/admin/product-variants/${variantUuid}`, payload)
}