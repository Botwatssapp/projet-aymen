import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import type { UseQueryResult } from '@tanstack/react-query'
import { fetchAdminOrderDetail, fetchAdminOrdersPage, patchAdminOrderShipping, patchAdminOrderStatus } from '@/api/adminOrdersApi'
import type { AdminOrderDetail, AdminOrderListParams, AdminOrderSummary } from '@/api/adminOrderTypes'
import type { PaginationMeta } from '@/api/http'
import { fetchAdminMe } from '@/api/admin'
import { adminMeQueryKey } from '@/api/adminSessionQueries'
import { useAuthStore } from '@/store/auth'

export const adminOrderKeys = {
  all: ['admin', 'orders'] as const,
  list: (params: AdminOrderListParams) => [...adminOrderKeys.all, 'list', params] as const,
  detail: (id: string) => [...adminOrderKeys.all, 'detail', id] as const,
}

export function useAdminStaff(): UseQueryResult<Awaited<ReturnType<typeof fetchAdminMe>>> {
  const token = useAuthStore((state) => state.token)
  return useQuery({
    queryKey: adminMeQueryKey(token),
    queryFn: fetchAdminMe,
    staleTime: 60_000,
  })
}

export function useAdminOrdersPage(params: AdminOrderListParams): UseQueryResult<{
  items: AdminOrderSummary[]
  meta: PaginationMeta
}> {
  return useQuery({
    queryKey: adminOrderKeys.list(params),
    queryFn: () => fetchAdminOrdersPage(params),
    placeholderData: (prev) => prev,
    staleTime: 15_000,
  })
}

export function useAdminOrderDetail(id: string | null): UseQueryResult<AdminOrderDetail> {
  return useQuery({
    queryKey: adminOrderKeys.detail(id ?? ''),
    queryFn: () => fetchAdminOrderDetail(id as string),
    enabled: Boolean(id),
  })
}

export function useAdminOrderStatusMutation() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: ({ id, status, comment }: { id: string; status: string; comment?: string }) =>
      patchAdminOrderStatus(id, { status, comment }),
    onSuccess: (data) => {
      void queryClient.invalidateQueries({ queryKey: adminOrderKeys.all })
      queryClient.setQueryData(adminOrderKeys.detail(data.id), data)
    },
  })
}

export function useAdminOrderShippingMutation() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: ({
      id,
      ...body
    }: {
      id: string
      carrier?: string
      tracking_number?: string
      tracking_url?: string
      shipment_status?: string
    }) => patchAdminOrderShipping(id, body),
    onSuccess: (data) => {
      void queryClient.invalidateQueries({ queryKey: adminOrderKeys.all })
      queryClient.setQueryData(adminOrderKeys.detail(data.id), data)
    },
  })
}