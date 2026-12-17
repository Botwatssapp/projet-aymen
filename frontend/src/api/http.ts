import type { AxiosRequestConfig } from 'axios'
import { apiClient } from './client'
import { parseAxiosError } from './errors'
import { type ApiEnvelope, assertApiSuccess, unwrapApiData } from './envelope'

export interface PaginationMeta {
  current_page: number
  per_page: number
  total?: number
  last_page?: number
  from?: number | null
  to?: number | null
  has_more?: boolean
}

export async function apiGet<T>(url: string, config?: AxiosRequestConfig): Promise<T> {
  try {
    const { data } = await apiClient.get<ApiEnvelope<T>>(url, config)
    return unwrapApiData<T>(data)
  } catch (error) {
    throw parseAxiosError(error)
  }
}

export async function apiPost<T>(url: string, body?: unknown, config?: AxiosRequestConfig): Promise<T> {
  try {
    const { data } = await apiClient.post<ApiEnvelope<T>>(url, body, config)
    return unwrapApiData<T>(data)
  } catch (error) {
    throw parseAxiosError(error)
  }
}

export async function apiPatch<T>(url: string, body?: unknown, config?: AxiosRequestConfig): Promise<T> {
  try {
    const { data } = await apiClient.patch<ApiEnvelope<T>>(url, body, config)
    return unwrapApiData<T>(data)
  } catch (error) {
    throw parseAxiosError(error)
  }
}

export async function apiDelete<T = void>(url: string, config?: AxiosRequestConfig): Promise<T> {
  try {
    const { data } = await apiClient.delete<ApiEnvelope<T> | { success: boolean; message?: string }>(
      url,
      config,
    )
    if (data === undefined || data === null) {
      return undefined as T
    }
    if (
      typeof data === 'object' &&
      'success' in data &&
      data.success &&
      !('data' in data)
    ) {
      return undefined as T
    }
    assertApiSuccess(data)
    return unwrapApiData<T>(data)
  } catch (error) {
    throw parseAxiosError(error)
  }
}

export async function apiGetPaginated<T>(url: string, config?: AxiosRequestConfig): Promise<{
  items: T[]
  meta: PaginationMeta
}> {
  try {
    const { data } = await apiClient.get<ApiEnvelope<T[]> & { meta?: PaginationMeta }>(url, config)
    assertApiSuccess(data)
    const meta = data.meta ?? { current_page: 1, per_page: (config?.params as { per_page?: number })?.per_page ?? 20 }
    return { items: data.data, meta }
  } catch (error) {
    throw parseAxiosError(error)
  }
}