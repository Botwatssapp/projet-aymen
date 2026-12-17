import { Link } from 'react-router-dom'
import { useTranslation } from 'react-i18next'
import { FiPlus } from 'react-icons/fi'
import { Badge } from '@/components/ui/Badge'
import { Price } from '@/components/ui/Price'
import { ProductImage } from '@/components/ui/ProductImage'
import { Rating } from '@/components/ui/Rating'
import { WishlistButton } from './WishlistButton'
import { useCartStore } from '@/store/cart'
import { useUiStore } from '@/store/ui'
import { cn } from '@/lib/utils'
import type { Product } from '@/types'

interface ProductCardProps {
  product: Product
  className?: string
  showRating?: boolean
}

export function ProductCard({ product, className, showRating = false }: ProductCardProps) {
  const { t } = useTranslation()
  const addLine = useCartStore((state) => state.addLine)
  const openCartDrawer = useUiStore((state) => state.openCartDrawer)
  const pushToast = useUiStore((state) => state.pushToast)

  const defaultVariant =
    product.variants.find((variant) => variant.price === product.price) ?? product.variants[0]

  const quickAdd = () => {
    void addLine(product, defaultVariant, 1)
      .then(() => {
        pushToast({
          tone: 'success',
          title: t('product.addedToCart'),
          description: `${product.name} — ${defaultVariant.label}`,
        })
        openCartDrawer()
      })
      .catch(() => {
        pushToast({ tone: 'error', title: t('common.error') })
      })
  }

  return (
    <article
      className={cn(
        'group relative flex flex-col overflow-hidden rounded-lg border border-line bg-white transition-all duration-500 ease-[cubic-bezier(.22,1,.36,1)] hover:-translate-y-1 hover:shadow-lift',
        className,
      )}
    >
      <div className="relative aspect-4/5 overflow-hidden bg-sand">
        <Link to={`/produit/${product.slug}`} className="block h-full w-full" tabIndex={-1}>
          <ProductImage
            vessel={product.vessel}
            hue={product.hue}
            alt={product.name}
            className="transition-transform duration-700 ease-[cubic-bezier(.22,1,.36,1)] group-hover:scale-[1.04] motion-reduce:transition-none motion-reduce:group-hover:scale-100"
          />
        </Link>

        <div className="absolute start-3 top-3 flex flex-col gap-2">
          {product.badge === 'bestSeller' && <Badge tone="gold">{t('common.bestSeller')}</Badge>}
          {product.badge === 'new' && <Badge tone="sand">{t('common.new')}</Badge>}
          {product.badge === 'sale' && <Badge tone="dark">{t('common.sale')}</Badge>}
        </div>

        <WishlistButton
          product={product}
          className="absolute end-3 top-3 opacity-0 transition-opacity duration-300 group-focus-within:opacity-100 group-hover:opacity-100 motion-reduce:opacity-100"
        />
      </div>

      <div className="flex flex-1 flex-col gap-1.5 p-5">
        <p className="eyebrow text-[10px]">{product.collection}</p>
        <h3 className="font-display text-lg leading-snug">
          <Link to={`/produit/${product.slug}`} className="link-underline">
            {product.name}
          </Link>
        </h3>
        <p className="line-clamp-2 text-xs text-muted">{product.tagline}</p>
        {showRating && <Rating value={product.rating} count={product.reviewCount} className="mt-1" />}

        <div className="mt-auto flex items-end justify-between gap-3 pt-4">
          <Price amount={product.price} compareAt={product.compareAtPrice} />
          <button
            type="button"
            onClick={quickAdd}
            disabled={product.stock === 0}
            aria-label={`${t('common.addToCart')} — ${product.name}`}
            className="flex h-9 w-9 items-center justify-center rounded-full border border-gold/50 text-gold-deep transition-all duration-300 hover:bg-gold hover:text-deep-brown disabled:opacity-40"
          >
            <FiPlus size={15} aria-hidden="true" />
          </button>
        </div>
      </div>
    </article>
  )
}

export default ProductCard
