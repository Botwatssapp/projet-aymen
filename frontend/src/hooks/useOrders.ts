import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import type { UseMutationResult, UseQueryResult } from '@tanstack/react-query'
import {
  cancelOrder,
  createOrder,
  fetchOrder,
  fetchOrdersPage,
  type CreateOrderInput,
  type MockCheckoutPayload,
  type OrdersPage,
} from '@/api/orders'
import type { Order } from '@/types'

export { useAddresses, useDefaultAddress, addressKeys } from '@/hooks/useAddresses'

export const orderKeys = {
  all: ['orders'] as const,
  list: (page: number) => [...orderKeys.all, 'list', page] as const,
  detail: (id: string) => [...orderKeys.all, 'detail', id] as const,
}

export function useOrders(page = 1, perPage = 15): UseQueryResult<OrdersPage> {
  return useQuery({
    queryKey: orderKeys.list(page),
    queryFn: () => fetchOrdersPage(page, perPage),
    placeholderData: (prev) => prev,
  })
}

export function useOrder(id: string | undefined): UseQueryResult<Order> {
  return useQuery({
    queryKey: orderKeys.detail(id ?? ''),
    queryFn: () => fetchOrder(id as string),
    enabled: Boolean(id),
    retry: (failureCount, error) => {
      if (error && typeof error === 'object' && 'status' in error && (error as { status: number }).status === 404) {
        return false
      }
      return failureCount < 1
    },
  })
}

export function useCreateOrder(): UseMutationResult<
  Order,
  Error,
  CreateOrderInput | MockCheckoutPayload
> {
  return useMutation({ mutationFn: createOrder })
}

export function useCancelOrder(): UseMutationResult<Order, Error, { uuid: string; reason?: string }> {
  const client = useQueryClient()

  return useMutation({
    mutationFn: ({ uuid, reason }) => cancelOrder(uuid, reason),
    onSuccess: (order) => {
      void client.invalidateQueries({ queryKey: orderKeys.all })
      client.setQueryData(orderKeys.detail(order.id), order)
    },
  })
}