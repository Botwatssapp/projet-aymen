import { useState } from 'react'
import { Link, Navigate, useNavigate } from 'react-router-dom'
import { useForm } from 'react-hook-form'
import { useTranslation } from 'react-i18next'
import { FiArrowLeft, FiCheck, FiShield } from 'react-icons/fi'
import { Button } from '@/components/ui/Button'
import { Input } from '@/components/ui/Input'
import { CheckoutSummary } from '@/pages/checkout/CheckoutSummary'
import { Select } from '@/components/ui/Select'
import type { MockCheckoutPayload } from '@/api/orders'
import { useCreateOrder } from '@/hooks/useOrders'
import { useFormatters } from '@/hooks/useUi'
import { useCartStore, useCartTotals } from '@/store/cart'
import { useUiStore } from '@/store/ui'
import { cn } from '@/lib/utils'

interface CheckoutForm {
  email: string
  firstName: string
  lastName: string
  line1: string
  line2: string
  city: string
  postalCode: string
  country: string
  phone: string
  shippingMethod: 'standard' | 'express' | 'pickup'
  paymentMethod: 'card' | 'cod' | 'bank'
}

const STEPS = ['checkout.stepInformation', 'checkout.stepShipping', 'checkout.stepPayment'] as const

const COUNTRIES = ['Maroc', 'France', 'Belgique', 'Suisse', 'Canada', 'États-Unis']

/** Démo locale — formulaire historique (VITE_USE_MOCKS=true). */
export function CheckoutLegacy() {
  const { t } = useTranslation()
  const navigate = useNavigate()
  const { price } = useFormatters()

  const lines = useCartStore((state) => state.lines)
  const clearCart = useCartStore((state) => state.clear)
  const totals = useCartTotals()
  const pushToast = useUiStore((state) => state.pushToast)
  const createOrder = useCreateOrder()

  const [step, setStep] = useState(0)

  const {
    register,
    handleSubmit,
    trigger,
    watch,
    formState: { errors },
  } = useForm<CheckoutForm>({
    defaultValues: {
      country: 'Maroc',
      shippingMethod: 'standard',
      paymentMethod: 'card',
    },
    mode: 'onTouched',
  })

  const paymentMethod = watch('paymentMethod')
  const shippingMethod = watch('shippingMethod')

  if (lines.length === 0 && !createOrder.isSuccess) {
    return <Navigate to="/panier" replace />
  }

  const goNext = async () => {
    const fields: (keyof CheckoutForm)[][] = [
      ['email', 'firstName', 'lastName', 'line1', 'city', 'postalCode', 'phone'],
      ['shippingMethod'],
      [],
    ]
    const valid = await trigger(fields[step])
    if (valid) setStep((current) => Math.min(current + 1, STEPS.length - 1))
  }

  const onSubmit = handleSubmit((values) => {
    const { paymentMethod: selectedPayment, ...addressFields } = values
    const payload: MockCheckoutPayload = {
      ...addressFields,
      paymentMethod: selectedPayment,
      lines,
      subtotal: totals.subtotal,
      shipping: totals.shipping,
      taxes: totals.taxes,
      total: totals.total,
    }
    createOrder.mutate(payload, {
      onSuccess: async (order) => {
        await clearCart()
        navigate('/commande/confirmation', { state: { order } })
      },
      onError: () => {
        pushToast({ tone: 'error', title: t('errors.serverTitle') })
      },
    })
  })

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
        <form onSubmit={onSubmit} noValidate className="rounded-lg border border-line bg-white p-6 sm:p-8">
          <section hidden={step !== 0} aria-label={t('checkout.stepInformation')}>
            <h2 className="font-display text-xl">{t('checkout.contactInformation')}</h2>
            <div className="mt-5">
              <Input
                label={t('common.email')}
                type="email"
                placeholder="rituel@aurous.ma"
                error={errors.email && t('common.required')}
                {...register('email', { required: true, pattern: /.+@.+\..+/ })}
              />
            </div>

            <h2 className="mt-9 font-display text-xl">{t('checkout.shippingAddress')}</h2>
            <div className="mt-5 grid gap-5 sm:grid-cols-2">
              <Input
                label={t('common.firstName')}
                error={errors.firstName && t('common.required')}
                {...register('firstName', { required: true })}
              />
              <Input
                label={t('common.lastName')}
                error={errors.lastName && t('common.required')}
                {...register('lastName', { required: true })}
              />
              <div className="sm:col-span-2">
                <Input
                  label={t('common.address')}
                  error={errors.line1 && t('common.required')}
                  {...register('line1', { required: true })}
                />
              </div>
              <div className="sm:col-span-2">
                <Input label={t('common.optional')} {...register('line2')} />
              </div>
              <Input
                label={t('common.city')}
                error={errors.city && t('common.required')}
                {...register('city', { required: true })}
              />
              <Input
                label={t('common.postalCode')}
                error={errors.postalCode && t('common.required')}
                {...register('postalCode', { required: true })}
              />
              <Select
                label={t('common.country')}
                options={COUNTRIES.map((country) => ({ value: country, label: country }))}
                {...register('country')}
              />
              <Input
                label={t('common.phone')}
                error={errors.phone && t('common.required')}
                {...register('phone', { required: true })}
              />
            </div>
          </section>

          <section hidden={step !== 1} aria-label={t('checkout.stepShipping')}>
            <h2 className="font-display text-xl">{t('checkout.shippingMethod')}</h2>
            <div className="mt-5 space-y-3">
              {(
                [
                  { value: 'standard', labelKey: 'checkout.standard', cost: 49 },
                  { value: 'express', labelKey: 'checkout.express', cost: 120 },
                  { value: 'pickup', labelKey: 'checkout.pickup', cost: 0 },
                ] as const
              ).map((option) => (
                <label
                  key={option.value}
                  className={cn(
                    'flex cursor-pointer items-center justify-between gap-4 rounded-md border p-4 transition-colors',
                    shippingMethod === option.value
                      ? 'border-gold bg-gold/6'
                      : 'border-line hover:border-gold/50',
                  )}
                >
                  <span className="flex items-center gap-3">
                    <input
                      type="radio"
                      value={option.value}
                      className="accent-[#D4A437]"
                      {...register('shippingMethod', { required: true })}
                    />
                    <span className="text-sm text-dark-brown">{t(option.labelKey)}</span>
                  </span>
                  <span className="text-sm text-amber">
                    {option.cost === 0 ? t('common.free') : price(option.cost)}
                  </span>
                </label>
              ))}
            </div>
          </section>

          <section hidden={step !== 2} aria-label={t('checkout.stepPayment')}>
            <h2 className="font-display text-xl">{t('checkout.paymentMethod')}</h2>
            <div className="mt-5 space-y-3">
              {(
                [
                  { value: 'card', labelKey: 'checkout.card' },
                  { value: 'cod', labelKey: 'checkout.cod' },
                  { value: 'bank', labelKey: 'checkout.bank' },
                ] as const
              ).map((option) => (
                <label
                  key={option.value}
                  className={cn(
                    'flex cursor-pointer items-center gap-3 rounded-md border p-4 transition-colors',
                    paymentMethod === option.value
                      ? 'border-gold bg-gold/6'
                      : 'border-line hover:border-gold/50',
                  )}
                >
                  <input
                    type="radio"
                    value={option.value}
                    className="accent-[#D4A437]"
                    {...register('paymentMethod', { required: true })}
                  />
                  <span className="text-sm text-dark-brown">{t(option.labelKey)}</span>
                </label>
              ))}
            </div>
            <div className="mt-6 rounded-md border border-dashed border-gold/40 bg-sand/25 p-5">
              <p className="text-sm font-medium text-dark-brown">{t('checkout.stripePrepareTitle')}</p>
              <p className="mt-2 text-xs leading-relaxed text-muted">{t('checkout.stripePrepareBody')}</p>
            </div>
            <p className="mt-6 flex items-start gap-2.5 text-xs text-muted">
              <FiShield aria-hidden="true" className="mt-0.5 shrink-0 text-gold" />
              {t('checkout.secureNote')}
            </p>
          </section>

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
              <Button size="lg" onClick={() => void goNext()}>
                {t('common.continue')}
              </Button>
            ) : (
              <Button type="submit" size="lg" loading={createOrder.isPending} disabled={createOrder.isPending}>
                {t('checkout.payNow')}
              </Button>
            )}
          </div>
        </form>

        <CheckoutSummary lines={lines} totals={totals} price={price} t={t} />
      </div>
    </div>
  )
}
