import { USE_MOCKS } from '@/api/client'
import { CheckoutAuthenticated } from '@/pages/checkout/CheckoutAuthenticated'
import { CheckoutLegacy } from '@/pages/checkout/CheckoutLegacy'

export function Checkout() {
  return USE_MOCKS ? <CheckoutLegacy /> : <CheckoutAuthenticated />
}

export default Checkout