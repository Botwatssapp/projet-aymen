import { apiClient } from './client'
import { unwrapApiData } from './envelope'

export interface AdminStaffCapabilities {
  backoffice: boolean
  is_administrator: boolean
  is_manager: boolean
  permissions: string[]
}

export interface AdminMeUser {
  id: string
  first_name: string
  last_name: string
  email: string
  roles?: string[]
  permissions?: string[]
}

export interface AdminMeResponse {
  user: AdminMeUser
  capabilities: AdminStaffCapabilities
}

export interface AdminPing {
  ok: boolean
  user_id: string
  backoffice: boolean
  admin: boolean
  capabilities: AdminStaffCapabilities
}

/** @deprecated Préférer fetchAdminMe pour le garde admin. */
export async function verifyAdminAccess(): Promise<AdminPing> {
  const { data } = await apiClient.get('/admin/ping')
  return unwrapApiData<AdminPing>(data)
}

export async function fetchAdminMe(): Promise<AdminMeResponse> {
  const { data } = await apiClient.get('/admin/me')
  return unwrapApiData<AdminMeResponse>(data)
}

export { fetchAdminDashboard } from './adminDashboardApi'

export type {
  AdminDashboardApiResponse,
  AdminDashboardKpi,
  AdminDashboardRecentOrder,
  AdminDashboardSalesTrendPoint,
} from './adminDashboardTypes'