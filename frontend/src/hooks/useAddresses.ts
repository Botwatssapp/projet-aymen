import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import type { UseQueryResult } from '@tanstack/react-query'
import {
  createAddress,
  deleteAddress,
  fetchAddresses,
  fetchDefaultAddress,
  setDefaultAddress,
  updateAddress,
  type AddressPayload,
} from '@/api/addresses'
import type { Address } from '@/types'

export const addressKeys = {
  all: ['addresses'] as const,
  list: () => [...addressKeys.all, 'list'] as const,
  default: () => [...addressKeys.all, 'default'] as const,
}

export function useAddresses(): UseQueryResult<Address[]> {
  return useQuery({
    queryKey: addressKeys.list(),
    queryFn: fetchAddresses,
  })
}

export function useDefaultAddress(): UseQueryResult<Address | null> {
  return useQuery({
    queryKey: addressKeys.default(),
    queryFn: fetchDefaultAddress,
  })
}

export function useCreateAddress() {
  const client = useQueryClient()
  return useMutation({
    mutationFn: (payload: AddressPayload) => createAddress(payload),
    onSuccess: () => {
      void client.invalidateQueries({ queryKey: addressKeys.all })
    },
  })
}

export function useUpdateAddress() {
  const client = useQueryClient()
  return useMutation({
    mutationFn: ({ id, payload }: { id: string; payload: Partial<AddressPayload> }) =>
      updateAddress(id, payload),
    onSuccess: () => {
      void client.invalidateQueries({ queryKey: addressKeys.all })
    },
  })
}

export function useSetDefaultAddress() {
  const client = useQueryClient()
  return useMutation({
    mutationFn: (id: string) => setDefaultAddress(id),
    onSuccess: () => {
      void client.invalidateQueries({ queryKey: addressKeys.all })
    },
  })
}

export function useDeleteAddress() {
  const client = useQueryClient()
  return useMutation({
    mutationFn: (id: string) => deleteAddress(id),
    onSuccess: () => {
      void client.invalidateQueries({ queryKey: addressKeys.all })
    },
  })
}