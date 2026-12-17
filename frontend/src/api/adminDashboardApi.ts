import { apiClient } from './client'
import type { AdminDashboardApiResponse } from './adminDashboardTypes'
import { unwrapApiData } from './envelope'

export async function fetchAdminDashboard(): Promise<AdminDashboardApiResponse> {
  const { data } = await apiClient.get('/admin/dashboard')
  return unwrapApiData<AdminDashboardApiResponse>(data)
}