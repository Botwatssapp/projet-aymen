import { Link } from 'react-router-dom'
import { useTranslation } from 'react-i18next'
import { FiHeart, FiTrash2 } from 'react-icons/fi'
import { Button, buttonStyles } from '@/components/ui/Button'
import { Card } from '@/components/ui/Card'
import { EmptyState } from '@/components/ui/Feedback'
import { Price } from '@/components/ui/Price'
import { ProductImage } from '@/components/ui/ProductImage'
import { fetchProductBySlug } from '@/api/products'
import { USE_MOCKS } from '@/api/client'
import { findProductById } from '@/data/products'
import { useCartStore } from '@/store/cart'
import { useUiStore } from '@/store/ui'
import { useWishlistStore } from '@/store/wishlist'

export function Wishlist() {
  const { t } = useTranslation()
  const entries = useWishlistStore((state) => state.entries)
  const remove = useWishlistStore((state) => state.remove)
  const addLine = useCartStore((state) => state.addLine)
  const openCartDrawer = useUiStore((state) => state.openCartDrawer)

  const moveToCart = (productId: string, slug: string) => {
    void (async () => {
      const product = USE_MOCKS ? findProductById(productId) : await fetchProductBySlug(slug)
      if (!product) return
      const variant =
        product.variants.find((entry) => entry.price === product.price) ?? product.variants[0]
      await addLine(product, variant, 1)
      await remove(productId)
      openCartDrawer()
    })()
  }

  return (
    <div className="space-y-6">
      <header>
        <h1 className="font-display text-3xl">{t('account.wishlist')}</h1>
        <p className="mt-1.5 text-sm text-muted">{t('common.addToWishlist')}</p>
      </header>

      {entries.length === 0 ? (
        <EmptyState
          title={t('account.noWishlist')}
          description={t('cart.emptyBody')}
          icon={<FiHeart size={22} aria-hidden="true" />}
          action={
            <Link to="/boutique" className={buttonStyles('primary', 'md')}>
              {t('cart.emptyCta')}
            </Link>
          }
        />
      ) : (
        <div className="grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
          {entries.map((entry) => (
            <Card key={entry.productId} padded={false} className="overflow-hidden">
              <Link to={`/produit/${entry.slug}`} className="block aspect-4/5 bg-sand">
                <ProductImage vessel={entry.vessel} hue={entry.hue} alt={entry.name} />
              </Link>
              <div className="p-5">
                <Link to={`/produit/${entry.slug}`} className="font-display text-lg link-underline">
                  {entry.name}
                </Link>
                <Price amount={entry.price} className="mt-2 block" />
                <div className="mt-4 flex items-center gap-2">
                  <Button size="sm" onClick={() => moveToCart(entry.productId, entry.slug)} className="flex-1">
                    {t('common.addToCart')}
                  </Button>
                  <button
                    type="button"
                    onClick={() => remove(entry.productId)}
                    aria-label={t('common.removeFromWishlist')}
                    className="flex h-9 w-9 items-center justify-center rounded-full border border-line text-muted transition-colors hover:border-danger hover:text-danger"
                  >
                    <FiTrash2 size={13} aria-hidden="true" />
                  </button>
                </div>
              </div>
            </Card>
          ))}
        </div>
      )}
    </div>
  )
}

export default Wishlist
