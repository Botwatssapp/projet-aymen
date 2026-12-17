import { USE_MOCKS } from './client'
import { apiGet } from './http'
import type { ShippingQuoteOption } from './orderTypes'
import { sleep } from '@/lib/utils'

const MOCK_OPTIONS: ShippingQuoteOption[] = [
  { code: 'ma-standard', name: 'Livraison standard', carrier: 'Amana', cost: 35, min_days: 2, max_days: 4 },
  { code: 'ma-express', name: 'Livraison express 24h', carrier: 'CTM Messagerie', cost: 79, min_days: 1, max_days: 1 },
  { code: 'pickup-agadir', name: 'Retrait en boutique (Agadir)', carrier: 'AUROUS', cost: 0, min_days: 1, max_days: 2 },
]

export async function fetchShippingQuote(countryCode: string): Promise<ShippingQuoteOption[]> {
  if (USE_MOCKS) {
    await sleep(120)
    return MOCK_OPTIONS
  }
  const payload = await apiGet<{
    country: string
    options: ShippingQuoteOption[]
  }>('/shipping/quote', { params: { country: countryCode.toUpperCase() } })
  return payload.options ?? []
}