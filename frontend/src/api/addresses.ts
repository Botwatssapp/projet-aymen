import { USE_MOCKS } from './client'
import { ApiClientError } from './errors'
import { apiDelete, apiGet, apiPatch, apiPost } from './http'
import { demoAddresses } from '@/data/account'
import { sleep } from '@/lib/utils'
import type { Address } from '@/types'

export interface AddressPayload {
  label?: string
  first_name: string
  last_name: string
  company?: string
  phone?: string
  line1: string
  line2?: string
  city: string
  region?: string
  postal_code?: string
  country_code: string
  is_default?: boolean
  type?: 'shipping' | 'billing' | 'both'
}

interface ApiAddress {
  id: string
  type?: string | null
  label?: string | null
  first_name: string
  last_name: string
  company?: string | null
  phone?: string | null
  line1: string
  line2?: string | null
  city: string
  region?: string | null
  postal_code?: string | null
  country_code: string
  is_default: boolean
}

export const ADDRESS_COUNTRY_OPTIONS: { value: string; labelKey: string }[] = [
  { value: 'MA', labelKey: 'account.countries.MA' },
  { value: 'FR', labelKey: 'account.countries.FR' },
  { value: 'BE', labelKey: 'account.countries.BE' },
  { value: 'CH', labelKey: 'account.countries.CH' },
  { value: 'CA', labelKey: 'account.countries.CA' },
  { value: 'US', labelKey: 'account.countries.US' },
]

export const COUNTRY_LABELS: Record<string, string> = {
  MA: 'Maroc',
  FR: 'France',
  BE: 'Belgique',
  CH: 'Suisse',
  CA: 'Canada',
  US: 'États-Unis',
}

export function mapApiAddress(api: ApiAddress): Address {
  const firstName = api.first_name
  const lastName = api.last_name

  return {
    id: api.id,
    label: api.label?.trim() || 'Adresse',
    firstName,
    lastName,
    fullName: `${firstName} ${lastName}`.trim(),
    line1: api.line1,
    line2: api.line2 ?? undefined,
    city: api.city,
    region: api.region ?? undefined,
    postalCode: api.postal_code ?? '',
    country: COUNTRY_LABELS[api.country_code] ?? api.country_code,
    countryCode: api.country_code,
    phone: api.phone ?? '',
    isDefault: api.is_default,
    company: api.company ?? undefined,
  }
}

export function selectDefaultAddress(addresses: Address[]): Address | null {
  if (addresses.length === 0) return null
  return addresses.find((entry) => entry.isDefault) ?? addresses[0]
}

export async function fetchAddresses(): Promise<Address[]> {
  if (USE_MOCKS) {
    await sleep(160)
    return demoAddresses
  }
  const rows = await apiGet<ApiAddress[]>('/account/addresses')
  return rows.map(mapApiAddress)
}

export async function fetchDefaultAddress(): Promise<Address | null> {
  if (USE_MOCKS) {
    await sleep(120)
    return selectDefaultAddress(demoAddresses)
  }
  try {
    const row = await apiGet<ApiAddress>('/account/addresses/default')
    return mapApiAddress(row)
  } catch (error) {
    if (error instanceof ApiClientError && error.status === 404) {
      return null
    }
    throw error
  }
}

export async function createAddress(payload: AddressPayload): Promise<Address> {
  if (USE_MOCKS) {
    await sleep(200)
    const created: Address = {
      id: `a-${Date.now()}`,
      label: payload.label ?? 'Adresse',
      firstName: payload.first_name,
      lastName: payload.last_name,
      fullName: `${payload.first_name} ${payload.last_name}`.trim(),
      line1: payload.line1,
      line2: payload.line2,
      city: payload.city,
      region: payload.region,
      postalCode: payload.postal_code ?? '',
      country: COUNTRY_LABELS[payload.country_code] ?? payload.country_code,
      countryCode: payload.country_code,
      phone: payload.phone ?? '',
      isDefault: Boolean(payload.is_default),
    }
    return created
  }
  const row = await apiPost<ApiAddress>('/account/addresses', payload)
  return mapApiAddress(row)
}

export async function updateAddress(uuid: string, payload: Partial<AddressPayload>): Promise<Address> {
  if (USE_MOCKS) {
    await sleep(200)
    const base = demoAddresses[0]
    return {
      ...base,
      id: uuid,
      firstName: payload.first_name ?? base.firstName,
      lastName: payload.last_name ?? base.lastName,
      fullName: `${payload.first_name ?? base.firstName} ${payload.last_name ?? base.lastName}`.trim(),
      line1: payload.line1 ?? base.line1,
      city: payload.city ?? base.city,
      isDefault: payload.is_default ?? base.isDefault,
    }
  }
  const row = await apiPatch<ApiAddress>(`/account/addresses/${uuid}`, payload)
  return mapApiAddress(row)
}

export async function setDefaultAddress(uuid: string): Promise<Address> {
  if (USE_MOCKS) {
    await sleep(160)
    return { ...demoAddresses[0], id: uuid, isDefault: true }
  }
  const row = await apiPatch<ApiAddress>(`/account/addresses/${uuid}/default`)
  return mapApiAddress(row)
}

export async function deleteAddress(uuid: string): Promise<void> {
  if (USE_MOCKS) {
    await sleep(160)
    return
  }
  await apiDelete(`/account/addresses/${uuid}`)
}