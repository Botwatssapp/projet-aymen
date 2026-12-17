import { useState } from 'react'
import { Link } from 'react-router-dom'
import { useTranslation } from 'react-i18next'
import {
  FiArrowRight,
  FiCreditCard,
  FiShield,
  FiShoppingBag,
  FiTrash2,
  FiTruck,
} from 'react-icons/fi'
import { Button, buttonStyles } from '@/components/ui/Button'
import { EmptyState } from '@/components/ui/Feedback'
import { Price } from '@/components/ui/Price'
import { ProductImage } from '@/components/ui/ProductImage'
import { QuantitySelector } from '@/components/ui/QuantitySelector'
import { Select } from '@/components/ui/Select'
import { useCartStore, useCartTotals } from '@/store/cart'
import { useFormatters } from '@/hooks/useUi'
import { useUiStore } from '@/store/ui'

const COUNTRIES = ['Maroc', 'France', 'Belgique', 'Suisse', 'Canada', 'États-Unis']

export function Cart() {
  const { t } = useTranslation()
  const { price } = useFormatters()
  const lines = useCartStore((state) => state.lines)
  const setQuantity = useCartStore((state) => state.setQuantity)
  const removeLine = useCartStore((state) => state.removeLine)
  const applyPromo = useCartStore((state) => state.applyPromo)
  const promoCode = useCartStore((state) => state.promoCode)
  const pushToast = useUiStore((state) => state.pushToast)
  const totals = useCartTotals()

  const [promoInput, setPromoInput] = useState('')

  const onApplyPromo = () => {
    void applyPromo(promoInput).then((applied) => {
      pushToast({
        tone: applied ? 'success' : 'error',
        title: applied ? t('cart.promoApplied') : t('cart.promoInvalid'),
      })
      if (applied) setPromoInput('')
    })
  }

  if (lines.length === 0) {
    return (
      <div className="container-au py-20">
        <EmptyState
          title={t('cart.empty')}
          description={t('cart.emptyBody')}
          icon={<FiShoppingBag size={22} aria-hidden="true" />}
          action={
            <Link to="/boutique" className={buttonStyles('primary', 'lg')}>
              {t('cart.emptyCta')}
            </Link>
          }
        />
      </div>
    )
  }

  return (
    <div className="container-au py-10 lg:py-14">
      <header>
        <h1 className="font-display text-4xl text-gold-deep md:text-5xl">{t('cart.title')}</h1>
        <p className="mt-2 text-sm text-muted">{t('cart.subtitle')}</p>
      </header>

      <div className="mt-10 grid gap-8 lg:grid-cols-[1.55fr_1fr]">
        {/* Lines */}
        <div>
          <ul className="space-y-4">
            {lines.map((line) => (
              <li
                key={line.key}
                className="flex flex-wrap items-center gap-5 rounded-lg border border-line bg-white p-4 sm:flex-nowrap"
              >
                <Link
                  to={`/produit/${line.slug}`}
                  className="h-24 w-20 shrink-0 overflow-hidden rounded-md bg-sand"
                >
                  <ProductImage vessel={line.vessel} hue={line.hue} showLabel={false} />
                </Link>

                <div className="min-w-0 flex-1">
                  <Link to={`/produit/${line.slug}`} className="font-display text-lg link-underline">
                    {line.name}
                  </Link>
                  <p className="mt-1 text-[10px] uppercase tracking-[0.16em] text-amber">
                    {line.variantLabel}
                  </p>
                  <div className="mt-3 flex items-center gap-4">
                    <QuantitySelector
                      size="sm"
                      value={line.quantity}
                      max={line.maxQuantity}
                      onChange={(quantity) => setQuantity(line.key, quantity)}
                    />
                    <button
                      type="button"
                      onClick={() => removeLine(line.key)}
                      className="flex items-center gap-1.5 text-[10px] uppercase tracking-[0.14em] text-muted transition-colors hover:text-danger"
                    >
                      <FiTrash2 size={12} aria-hidden="true" />
                      {t('cart.remove')}
                    </button>
                  </div>
                </div>

                <Price amount={line.price * line.quantity} size="lg" className="ms-auto" />
              </li>
            ))}
          </ul>

          {/* Shipping estimator */}
          <div className="mt-6 rounded-lg border border-line bg-sand/35 p-5">
            <h2 className="flex items-center gap-2.5 font-display text-base">
              <FiTruck aria-hidden="true" className="text-gold" />
              {t('cart.estimateShipping')}
            </h2>
            <div className="mt-4 grid gap-4 sm:grid-cols-3">
              <Select
                variant="boxed"
                aria-label={t('common.country')}
                options={COUNTRIES.map((country) => ({ value: country, label: country }))}
              />
              <input
                type="text"
                placeholder={t('common.city')}
                aria-label={t('common.city')}
                className="rounded-md border border-line bg-white px-4 py-2.5 text-sm outline-none focus:border-gold"
              />
              <input
                type="text"
                placeholder={t('common.postalCode')}
                aria-label={t('common.postalCode')}
                className="rounded-md border border-line bg-white px-4 py-2.5 text-sm outline-none focus:border-gold"
              />
            </div>
          </div>
        </div>

        {/* Summary */}
        <aside className="lg:sticky lg:top-28 lg:self-start">
          <div className="rounded-lg border border-line bg-white p-6">
            <h2 className="font-display text-xl">{t('cart.summary')}</h2>

            <dl className="mt-6 space-y-3 text-sm">
              <Row label={t('common.subtotal')} value={price(totals.subtotal)} />
              {totals.discount > 0 && (
                <Row
                  label={`${t('cart.promoCode')} ${promoCode ?? ''}`}
                  value={`− ${price(totals.discount)}`}
                  tone="success"
                />
              )}
              <Row
                label={t('common.shipping')}
                value={totals.shipping === 0 ? t('common.free') : price(totals.shipping)}
              />
              <Row label={t('common.taxes')} value={price(totals.taxes)} />
            </dl>

            <div className="mt-5 flex items-baseline justify-between border-t border-line pt-5">
              <span className="text-sm text-muted">{t('common.total')}</span>
              <Price amount={totals.total} size="lg" />
            </div>

            <div className="mt-6">
              <label
                htmlFor="promo"
                className="mb-2 block text-[10px] font-semibold uppercase tracking-[0.18em] text-muted"
              >
                {t('cart.promoCode')}
              </label>
              <div className="flex gap-2">
                <input
                  id="promo"
                  value={promoInput}
                  onChange={(event) => setPromoInput(event.target.value)}
                  placeholder={t('cart.promoPlaceholder')}
                  className="flex-1 rounded-md border border-line bg-sand/30 px-4 py-2.5 text-sm outline-none focus:border-gold"
                />
                <Button variant="subtle" size="md" onClick={onApplyPromo}>
                  {t('cart.promoApply')}
                </Button>
              </div>
            </div>

            <Link to="/commande" className={`${buttonStyles('primary', 'lg', true)} mt-6`}>
              {t('cart.checkout')}
              <FiArrowRight aria-hidden="true" className="rtl:rotate-180" />
            </Link>

            <div className="mt-5 flex items-center justify-center gap-4 text-muted">
              <span className="text-[9px] uppercase tracking-[0.18em]">
                {t('cart.securePayment')}
              </span>
              <FiCreditCard aria-hidden="true" />
              <FiShield aria-hidden="true" />
            </div>
          </div>

          <div className="mt-4 flex gap-3 rounded-lg border border-line bg-sand/35 p-5">
            <FiShield aria-hidden="true" className="mt-0.5 shrink-0 text-gold" />
            <div>
              <p className="text-sm font-medium text-dark-brown">{t('cart.guarantee')}</p>
              <p className="mt-1 text-xs text-muted">{t('cart.guaranteeBody')}</p>
            </div>
          </div>
        </aside>
      </div>
    </div>
  )
}

function Row({
  label,
  value,
  tone,
}: {
  label: string
  value: string
  tone?: 'success'
}) {
  return (
    <div className="flex items-center justify-between">
      <dt className="text-muted">{label}</dt>
      <dd className={tone === 'success' ? 'text-success' : 'text-dark-brown'}>{value}</dd>
    </div>
  )
}

export default Cart
