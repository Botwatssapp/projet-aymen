import { useEffect, useMemo, useState } from 'react'
import { Link, Navigate, useNavigate } from 'react-router-dom'
import { useTranslation } from 'react-i18next'
import { FiArrowLeft, FiCheck, FiMapPin, FiShield } from 'react-icons/fi'
import { beginCheckoutAttempt } from '@/api/checkoutIdempotency'
import { ApiClientError } from '@/api/errors'
import { fetchShippingQuote } from '@/api/shipping'
import type { CreateOrderInput } from '@/api/orders'
import type { ShippingQuoteOption } from '@/api/orderTypes'
import { Button } from '@/components/ui/Button'
import { ErrorState, LoadingSpinner } from '@/components/ui/Feedback'
import { CheckoutSummary } from '@/pages/checkout/CheckoutSummary'
import { useAddresses, useCreateOrder } from '@/hooks/useOrders'
import { useFormatters } from '@/hooks/useUi'
import { useAuthStore } from '@/store/auth'
import { useCartStore, useCartTotals } from '@/store/cart'
import { useUiStore } from '@/store/ui'
import { cn } from '@/lib/utils'
import type { Address } from '@/types'

const STEPS = ['checkout.stepAddress', 'checkout.stepShipping', 'checkout.stepConfirm'] as const

export function CheckoutAuthenticated() {
  const { t } = useTranslation()
  const navigate = useNavigate()
  const { price } = useFormatters()
  const user = useAuthStore((state) => state.user)

  const lines = useCartStore((state) => state.lines)
  const hydrate = useCartStore((state) => state.hydrate)
  const syncing = useCartStore((state) => state.syncing)
  const totals = useCartTotals()
  const pushToast = useUiStore((state) => state.pushToast)
  const createOrder = useCreateOrder()

  const { data: addresses, isLoading: addressesLoading, isError: addressesError, refetch: refetchAddresses } =
    useAddresses()

  const [step, setStep] = useState(0)
  const [selectedAddressId, setSelectedAddressId] = useState<string | null>(null)
  const [shippingOptions, setShippingOptions] = useState<ShippingQuoteOption[]>([])
  const [shippingLoading, setShippingLoading] = useState(false)
  const [shippingMethod, setShippingMethod] = useState<string | null>(null)
  const [customerNote, setCustomerNote] = useState('')
  const [submittedOnce, setSubmittedOnce] = useState(false)

  useEffect(() => {
    beginCheckoutAttempt()
    void hydrate()
  }, [hydrate])

  const selectedAddress = useMemo(() => {
    if (!addresses?.length) return null
    if (selectedAddressId) {
      return addresses.find((entry) => entry.id === selectedAddressId) ?? null
    }
    return addresses.find((entry) => entry.isDefault) ?? addresses[0]
  }, [addresses, selectedAddressId])

  useEffect(() => {
    if (selectedAddress && selectedAddressId === null) {
      setSelectedAddressId(selectedAddress.id)
    }
  }, [selectedAddress, selectedAddressId])

  useEffect(() => {
    const country = selectedAddress?.countryCode
    if (!country || step < 1) return

    let cancelled = false
    setShippingLoading(true)
    void fetchShippingQuote(country)
      .then((options) => {
        if (cancelled) return
        setShippingOptions(options)
        if (!shippingMethod && options[0]) setShippingMethod(options[0].code)
      })
      .catch(() => {
        if (!cancelled) {
          setShippingOptions([])
          pushToast({ tone: 'error', title: t('checkout.shippingLoadError') })
        }
      })
      .finally(() => {
        if (!cancelled) setShippingLoading(false)
      })

    return () => {
      cancelled = true
    }
  }, [selectedAddress?.countryCode, step, shippingMethod, pushToast, t])

  if (!user) {
    return <Navigate to={`/connexion?redirect=${encodeURIComponent('/commande')}`} replace />
  }

  if (!syncing && lines.length === 0 && !createOrder.isSuccess && !createOrder.isPending) {
    return <Navigate to="/panier" replace />
  }

  const goNext = () => {
    if (step === 0 && !selectedAddress) {
      pushToast({ tone: 'error', title: t('checkout.selectAddress') })
      return
    }
    if (step === 1 && !shippingMethod) {
      pushToast({ tone: 'error', title: t('checkout.selectShipping') })
      return
    }
    setStep((current) => Math.min(current + 1, STEPS.length - 1))
  }

  const handlePlaceOrder = () => {
    if (!selectedAddress || createOrder.isPending || submittedOnce) return

  const payload: CreateOrderInput = {
      shipping_address_uuid: selectedAddress.id,
      shipping_method: shippingMethod ?? undefined,
      customer_note: customerNote.trim() || undefined,
    }

    setSubmittedOnce(true)
    createOrder.mutate(payload, {
      onSuccess: async (order) => {
        await hydrate()
        navigate('/commande/confirmation', { state: { order } })
      },
      onError: (error) => {
        setSubmittedOnce(false)
        if (error instanceof ApiClientError) {
          if (error.status === 422 || error.code === 'INSUFFICIENT_STOCK' || error.code === 'CART_EMPTY') {
            void hydrate()
          }
          pushToast({ tone: 'error', title: error.message || t('errors.serverTitle') })
          return
        }
        pushToast({ tone: 'error', title: t('checkout.networkRetryHint') })
      },
    })
  }

  return (
    <div className="container-au py-10 lg:py-14">
      <div className="flex flex-wrap items-center justify-between gap-6">
        <h1 className="font-display text-3xl">{t('checkout.title')}</h1>
        <ol className="flex flex-wrap items-center gap-5">
          {STEPS.map((labelKey, index) => (
            <li key={labelKey} className="flex items-center gap-2.5">
              <span
                className={cn(
                  'flex h-6 w-6 items-center justify-center rounded-full border text-[10px] font-semibold transition-colors',
                  index < step
                    ? 'border-gold bg-gold text-deep-brown'
                    : index === step
                      ? 'border-gold text-gold-deep'
                      : 'border-line text-muted',
                )}
              >
                {index < step ? <FiCheck size={11} aria-hidden="true" /> : index + 1}
              </span>
              <span
                className={cn(
                  'text-xs uppercase tracking-[0.14em]',
                  index === step ? 'text-dark-brown' : 'text-muted',
                )}
                aria-current={index === step ? 'step' : undefined}
              >
                {t(labelKey)}
              </span>
            </li>
          ))}
        </ol>
      </div>

      <div className="mt-10 grid gap-10 lg:grid-cols-[1.4fr_1fr]">
        <div className="rounded-lg border border-line bg-white p-6 sm:p-8">
          <CheckoutStepPanel
            step={step}
            addressesLoading={addressesLoading}
            addressesError={addressesError}
            addresses={addresses}
            selectedAddressId={selectedAddressId}
            setSelectedAddressId={setSelectedAddressId}
            refetchAddresses={refetchAddresses}
            shippingLoading={shippingLoading}
            shippingOptions={shippingOptions}
            shippingMethod={shippingMethod}
            setShippingMethod={setShippingMethod}
            customerNote={customerNote}
            setCustomerNote={setCustomerNote}
            price={price}
            t={t}
          />

          <div className="mt-9 flex items-center justify-between gap-4 border-t border-line pt-6">
            {step === 0 ? (
              <Link
                to="/panier"
                className="inline-flex items-center gap-2 text-xs uppercase tracking-[0.14em] text-muted transition-colors hover:text-amber"
              >
                <FiArrowLeft aria-hidden="true" className="rtl:rotate-180" />
                {t('checkout.returnToCart')}
              </Link>
            ) : (
              <button
                type="button"
                onClick={() => setStep((current) => current - 1)}
                className="inline-flex items-center gap-2 text-xs uppercase tracking-[0.14em] text-muted transition-colors hover:text-amber"
              >
                <FiArrowLeft aria-hidden="true" className="rtl:rotate-180" />
                {t('common.previous')}
              </button>
            )}

            {step < STEPS.length - 1 ? (
              <Button size="lg" onClick={goNext}>
                {t('common.continue')}
              </Button>
            ) : (
              <Button
                size="lg"
                loading={createOrder.isPending}
                disabled={createOrder.isPending || submittedOnce}
                onClick={handlePlaceOrder}
              >
                {t('checkout.placeOrder')}
              </Button>
            )}
          </div>
        </div>

        <CheckoutSummary
          lines={lines}
          totals={totals}
          price={price}
          t={t}
          footerNote={t('checkout.serverTotalsHint')}
        />
      </div>

    </div>
  )
}

function CheckoutStepPanel(props: {
  step: number
  addressesLoading: boolean
  addressesError: boolean
  addresses: Address[] | undefined
  selectedAddressId: string | null
  setSelectedAddressId: (id: string) => void
  refetchAddresses: () => void
  shippingLoading: boolean
  shippingOptions: ShippingQuoteOption[]
  shippingMethod: string | null
  setShippingMethod: (code: string) => void
  customerNote: string
  setCustomerNote: (value: string) => void
  price: (n: number) => string
  t: ReturnType<typeof useTranslation>['t']
}) {
  const {
    step,
    addressesLoading,
    addressesError,
    addresses,
    selectedAddressId,
    setSelectedAddressId,
    refetchAddresses,
    shippingLoading,
    shippingOptions,
    shippingMethod,
    setShippingMethod,
    customerNote,
    setCustomerNote,
    price,
    t,
  } = props

  return (
    <>
      {step === 0 && (
        <section aria-label={t('checkout.stepAddress')}>
          <h2 className="font-display text-xl">{t('checkout.shippingAddress')}</h2>
          <p className="mt-2 text-sm text-muted">{t('checkout.addressBookHint')}</p>

          {addressesLoading ? (
            <div className="mt-8">
              <LoadingSpinner />
            </div>
          ) : addressesError ? (
            <div className="mt-6">
              <ErrorState onRetry={() => refetchAddresses()} />
            </div>
          ) : !addresses?.length ? (
            <EmptyAddressesPanel t={t} />
          ) : (
            <ul className="mt-6 space-y-3">
              {addresses.map((address) => (
                <li key={address.id}>
                  <label
                    className={cn(
                      'flex cursor-pointer gap-4 rounded-md border p-4 transition-colors',
                      selectedAddressId === address.id
                        ? 'border-gold bg-gold/6'
                        : 'border-line hover:border-gold/40',
                    )}
                  >
                    <input
                      type="radio"
                      name="shipping-address"
                      className="mt-1 accent-[#D4A437]"
                      checked={selectedAddressId === address.id}
                      onChange={() => setSelectedAddressId(address.id)}
                    />
                    <span className="flex-1 text-sm">
                      <span className="flex items-center gap-2 font-medium text-dark-brown">
                        <FiMapPin aria-hidden className="text-gold" />
                        {address.label}
                        {address.isDefault && (
                          <span className="text-[10px] uppercase tracking-[0.14em] text-muted">
                            {t('account.default')}
                          </span>
                        )}
                      </span>
                      <span className="mt-1 block text-muted">
                        {address.fullName} — {address.line1}, {address.city} ({address.countryCode})
                      </span>
                    </span>
                  </label>
                </li>
              ))}
            </ul>
          )}

          <Link
            to="/compte/adresses"
            className="mt-6 inline-flex text-xs uppercase tracking-[0.14em] text-amber hover:text-gold"
          >
            {t('checkout.manageAddresses')}
          </Link>
        </section>
      )}

      {step === 1 && (
        <section aria-label={t('checkout.stepShipping')}>
          <h2 className="font-display text-xl">{t('checkout.shippingMethod')}</h2>
          {shippingLoading ? (
            <div className="mt-6">
              <LoadingSpinner />
            </div>
          ) : shippingOptions.length === 0 ? (
            <p className="mt-4 text-sm text-muted">{t('checkout.noShippingOptions')}</p>
          ) : (
            <ul className="mt-5 space-y-3">
              {shippingOptions.map((option) => (
                <li key={option.code}>
                  <label
                    className={cn(
                      'flex cursor-pointer items-center justify-between gap-4 rounded-md border p-4 transition-colors',
                      shippingMethod === option.code ? 'border-gold bg-gold/6' : 'border-line',
                    )}
                  >
                    <span className="flex items-center gap-3">
                      <input
                        type="radio"
                        name="shipping-method"
                        className="accent-[#D4A437]"
                        checked={shippingMethod === option.code}
                        onChange={() => setShippingMethod(option.code)}
                      />
                      <span>
                        <span className="block text-sm font-medium text-dark-brown">{option.name}</span>
                        <span className="block text-xs text-muted">{option.carrier}</span>
                      </span>
                    </span>
                    <span className="text-sm text-amber">
                      {option.cost === 0 ? t('common.free') : price(option.cost)}
                    </span>
                  </label>
                </li>
              ))}
            </ul>
          )}
        </section>
      )}

      {step === 2 && (
        <section aria-label={t('checkout.stepConfirm')}>
          <h2 className="font-display text-xl">{t('checkout.stepConfirm')}</h2>
          <div className="mt-5 rounded-md border border-gold/30 bg-sand/30 p-4 text-sm text-dark-brown">
            <p>{t('checkout.paymentPendingNotice')}</p>
          </div>
          <label className="mt-6 block text-sm text-muted">
            {t('checkout.customerNoteLabel')}
            <textarea
              className="mt-2 w-full rounded-md border border-line bg-white p-3 text-sm text-dark-brown"
              rows={3}
              maxLength={1000}
              value={customerNote}
              onChange={(event) => setCustomerNote(event.target.value)}
            />
          </label>
          <p className="mt-6 flex items-start gap-2.5 text-xs text-muted">
            <FiShield aria-hidden className="mt-0.5 shrink-0 text-gold" />
            {t('checkout.secureNote')}
          </p>
        </section>
      )}
    </>
  )
}

function EmptyAddressesPanel({ t }: { t: ReturnType<typeof useTranslation>['t'] }) {
  return (
    <div className="mt-8 rounded-md border border-dashed border-line p-6 text-center text-sm text-muted">
      <p>{t('checkout.noAddresses')}</p>
      <Link to="/compte/adresses" className="mt-4 inline-flex text-amber hover:text-gold">
        {t('checkout.addAddressCta')}
      </Link>
    </div>
  )
}
