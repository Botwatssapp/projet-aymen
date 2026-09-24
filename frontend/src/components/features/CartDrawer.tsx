import { Link } from 'react-router-dom'
import { useTranslation } from 'react-i18next'
import { FiShoppingBag, FiTrash2 } from 'react-icons/fi'
import { Button, buttonStyles } from '@/components/ui/Button'
import { Drawer } from '@/components/ui/Drawer'
import { EmptyState } from '@/components/ui/Feedback'
import { Price } from '@/components/ui/Price'
import { ProductImage } from '@/components/ui/ProductImage'
import { QuantitySelector } from '@/components/ui/QuantitySelector'
import { FREE_SHIPPING_THRESHOLD, useCartStore, useCartTotals } from '@/store/cart'
import { useFormatters } from '@/hooks/useUi'
import { useUiStore } from '@/store/ui'

export function CartDrawer() {
  const { t } = useTranslation()
  const { price } = useFormatters()
  const open = useUiStore((state) => state.cartDrawerOpen)
  const close = useUiStore((state) => state.closeCartDrawer)
  const lines = useCartStore((state) => state.lines)
  const setQuantity = useCartStore((state) => state.setQuantity)
  const removeLine = useCartStore((state) => state.removeLine)
  const totals = useCartTotals()

  const progress = Math.min((totals.subtotal / FREE_SHIPPING_THRESHOLD) * 100, 100)

  return (
    <Drawer open={open} onClose={close} title={t('cart.drawerTitle')}>
      {lines.length === 0 ? (
        <EmptyState
          title={t('cart.empty')}
          description={t('cart.emptyBody')}
          icon={<FiShoppingBag size={22} aria-hidden="true" />}
          action={
            <Link to="/boutique" onClick={close} className={buttonStyles('primary', 'md')}>
              {t('cart.emptyCta')}
            </Link>
          }
          className="border-0 bg-transparent"
        />
      ) : (
        <div className="flex h-full flex-col">
          {totals.freeShippingRemaining > 0 && (
            <div className="mb-5 rounded-md bg-sand/60 p-4">
              <p className="text-xs text-dark-brown">
                {t('common.shipping')} — {price(totals.freeShippingRemaining)}
              </p>
              <div className="mt-2 h-1 overflow-hidden rounded-full bg-white">
                <div
                  className="h-full rounded-full bg-linear-to-r from-gold-deep to-gold transition-[width] duration-700"
                  style={{ width: `${progress}%` }}
                />
              </div>
            </div>
          )}

          <ul className="flex-1 space-y-5">
            {lines.map((line) => (
              <li key={line.key} className="flex gap-4">
                <Link
                  to={`/produit/${line.slug}`}
                  onClick={close}
                  className="h-24 w-20 shrink-0 overflow-hidden rounded-md bg-sand"
                >
                  <ProductImage vessel={line.vessel} hue={line.hue} showLabel={false} />
                </Link>
                <div className="flex flex-1 flex-col">
                  <div className="flex items-start justify-between gap-3">
                    <div>
                      <p className="font-display text-base leading-tight">{line.name}</p>
                      <p className="mt-0.5 text-[10px] uppercase tracking-[0.16em] text-muted">
                        {line.variantLabel}
                      </p>
                    </div>
                    <Price amount={line.price * line.quantity} size="sm" />
                  </div>
                  <div className="mt-auto flex items-center justify-between pt-3">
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
              </li>
            ))}
          </ul>

          <div className="mt-6 space-y-4 border-t border-line pt-5">
            <div className="flex items-center justify-between text-sm">
              <span className="text-muted">{t('common.subtotal')}</span>
              <span className="font-medium text-dark-brown">{price(totals.subtotal)}</span>
            </div>
            <p className="text-xs text-muted">{t('cart.calculatedAtCheckout')}</p>
            <Link
              to="/panier"
              onClick={close}
              className={buttonStyles('primary', 'lg', true)}
            >
              {t('cart.checkout')}
            </Link>
            <Button variant="ghost" size="sm" fullWidth onClick={close}>
              {t('cart.continueShopping')}
            </Button>
          </div>
        </div>
      )}
    </Drawer>
  )
}

export default CartDrawer
