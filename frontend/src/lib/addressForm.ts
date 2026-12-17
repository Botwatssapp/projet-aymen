import type { AddressPayload } from '@/api/addresses'
import type { Address } from '@/types'

export interface AddressFormValues {
  label: string
  firstName: string
  lastName: string
  phone: string
  line1: string
  line2: string
  city: string
  region: string
  postalCode: string
  countryCode: string
  isDefault: boolean
}

export const EMPTY_ADDRESS_FORM: AddressFormValues = {
  label: '',
  firstName: '',
  lastName: '',
  phone: '',
  line1: '',
  line2: '',
  city: '',
  region: '',
  postalCode: '',
  countryCode: 'MA',
  isDefault: false,
}

export function addressToFormValues(address?: Address | null): AddressFormValues {
  if (!address) return { ...EMPTY_ADDRESS_FORM }
  return {
    label: address.label,
    firstName: address.firstName,
    lastName: address.lastName,
    phone: address.phone,
    line1: address.line1,
    line2: address.line2 ?? '',
    city: address.city,
    region: address.region ?? '',
    postalCode: address.postalCode,
    countryCode: address.countryCode || 'MA',
    isDefault: address.isDefault,
  }
}

export function formValuesToPayload(values: AddressFormValues): AddressPayload {
  return {
    label: values.label.trim() || undefined,
    first_name: values.firstName.trim(),
    last_name: values.lastName.trim(),
    phone: values.phone.trim() || undefined,
    line1: values.line1.trim(),
    line2: values.line2.trim() || undefined,
    city: values.city.trim(),
    region: values.region.trim() || undefined,
    postal_code: values.postalCode.trim() || undefined,
    country_code: values.countryCode,
    is_default: values.isDefault,
    type: 'shipping',
  }
}

export function firstFieldError(errors?: Record<string, string[]>): string | undefined {
  if (!errors) return undefined
  const first = Object.values(errors).flat()[0]
  return first
}