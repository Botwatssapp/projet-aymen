import { apiGet } from './http'

export interface StorefrontPolicies {
  returns: {
    operational_window_days: number
    operational_window_description: string
    legal_notice: string
    legal_notice_hint: string
  }
}

export async function fetchStorefrontPolicies(): Promise<StorefrontPolicies> {
  return apiGet<StorefrontPolicies>('/storefront/policies')
}