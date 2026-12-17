import type { TFunction } from 'i18next'
import { Price } from '@/components/ui/Price'
import { ProductImage } from '@/components/ui/ProductImage'
import type { CartTotals } from '@/store/cart'
import type { CartLine } from '@/types'

interface CheckoutSummaryProps {
  lines: CartLine[]
  totals: CartTotals
  price: (amount: number) => string
  t: TFunction
  footerNote?: string
}

export function CheckoutSummary({ lines, totals, price, t, footerNote }: CheckoutSummaryProps) {
  return (
    <aside className="lg:sticky lg:top-28 lg:self-start">
      <div className="rounded-lg border border-line bg-white p-6">
        <h2 className="font-display text-xl">{t('checkout.orderSummary')}</h2>
        {footerNote && <p className="mt-2 text-xs text-muted">{footerNote}</p>}

        <ul className="mt-5 space-y-4 border-b border-line pb-5">
          {lines.map((line) => (
            <li key={line.key} className="flex items-center gap-4">
              <span className="h-16 w-14 shrink-0 overflow-hidden rounded-md bg-sand">
                <ProductImage vessel={line.vessel} hue={line.hue} showLabel={false} />
              </span>
              <span className="flex-1">
                <span className="block font-display text-sm">{line.name}</span>
                <span className="block text-[10px] uppercase tracking-[0.14em] text-muted">
                  {line.variantLabel} · ×{line.quantity}
                </span>
              </span>
              <Price amount={line.price * line.quantity} size="sm" />
            </li>
          ))}
        </ul>

        <dl className="mt-5 space-y-3 text-sm">
          <div className="flex justify-between">
            <dt className="text-muted">{t('common.subtotal')}</dt>
            <dd>{price(totals.subtotal)}</dd>
          </div>
          {totals.discount > 0 && (
            <div className="flex justify-between text-amber">
              <dt>{t('common.discount')}</dt>
              <dd>-{price(totals.discount)}</dd>
            </div>
          )}
          <div className="flex justify-between">
            <dt className="text-muted">{t('common.shipping')}</dt>
            <dd>{totals.shipping === 0 ? t('common.free') : price(totals.shipping)}</dd>
          </div>
          {totals.taxes > 0 && (
            <div className="flex justify-between">
              <dt className="text-muted">{t('common.taxes')}</dt>
              <dd>{price(totals.taxes)}</dd>
            </div>
          )}
        </dl>

        <div className="mt-5 flex items-end justify-between border-t border-line pt-5">
          <span>
            <span className="block text-[9px] uppercase tracking-[0.18em] text-muted">
              {t('checkout.estimatedTotal')}
            </span>
            <span className="text-sm text-muted">{t('common.total')}</span>
          </span>
          <Price amount={totals.total} size="lg" />
        </div>
      </div>
    </aside>
  )
}