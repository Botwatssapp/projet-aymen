import { useMutation, useQuery } from '@tanstack/react-query'
import type { UseMutationResult, UseQueryResult } from '@tanstack/react-query'
import { createOrder, fetchAddresses, fetchOrder, fetchOrders } from '@/api/orders'
import type { CheckoutPayload } from '@/api/orders'
import type { Address, Order } from '@/types'

export function useOrders(): UseQueryResult<Order[]> {
  return useQuery({ queryKey: ['orders'], queryFn: fetchOrders })
}

export function useOrder(reference: string | undefined): UseQueryResult<Order> {
  return useQuery({
    queryKey: ['orders', reference ?? ''],
    queryFn: () => fetchOrder(reference as string),
    enabled: Boolean(reference),
    retry: false,
  })
}

export function useAddresses(): UseQueryResult<Address[]> {
  return useQuery({ queryKey: ['addresses'], queryFn: fetchAddresses })
}

export function useCreateOrder(): UseMutationResult<Order, Error, CheckoutPayload> {
  return useMutation({ mutationFn: createOrder })
}
