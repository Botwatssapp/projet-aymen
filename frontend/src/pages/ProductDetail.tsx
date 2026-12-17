import { useEffect, useState } from 'react'
import { Link, useParams } from 'react-router-dom'
import { useTranslation } from 'react-i18next'
import { FiCheck, FiMapPin, FiRefreshCw, FiTruck } from 'react-icons/fi'
import { Badge } from '@/components/ui/Badge'
import { Breadcrumb } from '@/components/ui/Breadcrumb'
import { Button } from '@/components/ui/Button'
import { ErrorState, Skeleton } from '@/components/ui/Feedback'
import { Price } from '@/components/ui/Price'
import { ProductImage } from '@/components/ui/ProductImage'
import { QuantitySelector } from '@/components/ui/QuantitySelector'
import { Rating } from '@/components/ui/Rating'
import { SectionHeading } from '@/components/ui/SectionHeading'
import { Tabs } from '@/components/ui/Tabs'
import { ProductGrid } from '@/components/features/ProductGrid'
import { WishlistButton } from '@/components/features/WishlistButton'
import { CATEGORY_LABELS } from '@/data/products'
import { useProduct, useProductReviews, useRelatedProducts } from '@/hooks/useProducts'
import { useCartStore } from '@/store/cart'
import { useUiStore } from '@/store/ui'
import { cn, localeKey } from '@/lib/utils'

export function ProductDetail() {
  const { slug } = useParams<{ slug: string }>()
  const { t, i18n } = useTranslation()
  const locale = localeKey(i18n.language)

  const { data: product, isLoading, isError, refetch } = useProduct(slug)
  const related = useRelatedProducts(slug, 4)
  const reviews = useProductReviews(product?.slug, product?.name)

  const addLine = useCartStore((state) => state.addLine)
  const openCartDrawer = useUiStore((state) => state.openCartDrawer)
  const pushToast = useUiStore((state) => state.pushToast)

  const [variantId, setVariantId] = useState<string | null>(null)
  const [quantity, setQuantity] = useState(1)
  const [activeImage, setActiveImage] = useState(0)

  useEffect(() => {
    setVariantId(null)
    setQuantity(1)
    setActiveImage(0)
  }, [slug])

  if (isError) {
    return (
      <div className="container-au py-20">
        <ErrorState onRetry={() => void refetch()} />
      </div>
    )
  }

  if (isLoading || !product) {
    return (
      <div className="container-au grid gap-12 py-14 lg:grid-cols-2">
        <Skeleton className="aspect-4/5 w-full" />
        <div className="space-y-4">
          <Skeleton className="h-3 w-28" />
          <Skeleton className="h-10 w-3/4" />
          <Skeleton className="h-4 w-40" />
          <Skeleton className="h-24 w-full" />
          <Skeleton className="h-12 w-52" />
        </div>
      </div>
    )
  }

  const variant =
    product.variants.find((entry) => entry.id === variantId) ??
    product.variants.find((entry) => entry.price === product.price) ??
    product.variants[0]

  const gallery = product.gallery.length ? product.gallery : [product.vessel]
  const soldOut = variant.stock === 0

  const onAdd = () => {
    void addLine(product, variant, quantity)
      .then(() => {
        pushToast({
          tone: 'success',
          title: t('product.addedToCart'),
          description: `${product.name} — ${variant.label}`,
        })
        openCartDrawer()
      })
      .catch(() => {
        pushToast({ tone: 'error', title: t('common.error') })
      })
  }

  return (
    <>
      <div className="container-au py-8 lg:py-12">
        <Breadcrumb
          items={[
            { label: t('brand.name'), to: '/' },
            { label: t('shop.title'), to: '/boutique' },
            { label: product.name },
          ]}
        />

        <div className="mt-8 grid gap-12 lg:grid-cols-[1.05fr_1fr] lg:gap-16">
          {/* Gallery */}
          <div>
            <div className="overflow-hidden rounded-lg border border-line bg-sand">
              <ProductImage
                vessel={gallery[activeImage] ?? product.vessel}
                hue={product.hue}
                alt={product.name}
              />
            </div>
            <div className="mt-4 grid grid-cols-3 gap-4">
              {gallery.map((vessel, index) => (
                <button
                  key={`${vessel}-${index}`}
                  type="button"
                  onClick={() => setActiveImage(index)}
                  aria-label={`${product.name} — ${index + 1}`}
                  aria-current={index === activeImage}
                  className={cn(
                    'aspect-square overflow-hidden rounded-md border bg-sand transition-colors duration-300',
                    index === activeImage ? 'border-gold' : 'border-line hover:border-gold/50',
                  )}
                >
                  <ProductImage vessel={vessel} hue={product.hue + index * 4} showLabel={false} />
                </button>
              ))}
            </div>
          </div>

          {/* Purchase panel */}
          <div>
            <p className="eyebrow">{CATEGORY_LABELS[product.category][locale]}</p>
            <h1 className="mt-3 font-display text-4xl leading-tight md:text-[2.75rem]">
              {product.name}
            </h1>

            <div className="mt-4 flex flex-wrap items-center gap-4">
              <Price amount={variant.price} compareAt={variant.compareAtPrice ?? product.compareAtPrice} size="lg" />
              <Rating value={product.rating} count={product.reviewCount} />
            </div>

            <p className="mt-6 text-sm leading-relaxed text-muted">{product.description}</p>

            <div className="mt-6 flex flex-wrap gap-2">
              <Badge tone="outline">100 % {t('home.trustPure')}</Badge>
              <Badge tone="outline">{t('home.trustCold')}</Badge>
              <Badge tone="outline">{product.collection}</Badge>
            </div>

            {/* Variants */}
            <fieldset className="mt-8">
              <legend className="mb-3 text-[10px] font-semibold uppercase tracking-[0.18em] text-muted">
                {t('product.sizeLabel')}
              </legend>
              <div className="flex flex-wrap gap-2.5">
                {product.variants.map((entry) => (
                  <button
                    key={entry.id}
                    type="button"
                    onClick={() => setVariantId(entry.id)}
                    aria-pressed={entry.id === variant.id}
                    disabled={entry.stock === 0}
                    className={cn(
                      'rounded-full border px-5 py-2.5 text-xs transition-all duration-300 disabled:opacity-40',
                      entry.id === variant.id
                        ? 'border-gold bg-gold/12 text-dark-brown'
                        : 'border-line text-muted hover:border-gold/60',
                    )}
                  >
                    {entry.label}
                  </button>
                ))}
              </div>
            </fieldset>

            <div className="mt-7 flex flex-wrap items-center gap-3">
              <QuantitySelector
                value={quantity}
                onChange={setQuantity}
                max={Math.max(variant.stock, 1)}
              />
              <Button size="lg" onClick={onAdd} disabled={soldOut} className="flex-1 sm:flex-none">
                {soldOut ? t('common.outOfStock') : t('common.addToCart')}
              </Button>
              <WishlistButton product={product} className="h-11 w-11" />
            </div>

            <p
              className={cn(
                'mt-3 text-xs',
                variant.stock > 10 ? 'text-success' : variant.stock > 0 ? 'text-amber' : 'text-danger',
              )}
            >
              {variant.stock > 10
                ? t('common.inStock')
                : variant.stock > 0
                  ? `${t('common.lowStock')} — ${variant.stock}`
                  : t('common.outOfStock')}
            </p>

            <ul className="mt-7 space-y-2.5 border-t border-line pt-6 text-xs text-muted">
              <li className="flex items-center gap-2.5">
                <FiTruck aria-hidden="true" className="text-gold" />
                {t('product.shippingNote')}
              </li>
              <li className="flex items-center gap-2.5">
                <FiRefreshCw aria-hidden="true" className="text-gold" />
                {t('product.returnsNote')}
              </li>
              <li className="flex items-center gap-2.5">
                <FiMapPin aria-hidden="true" className="text-gold" />
                {t('product.originNote')}
              </li>
            </ul>

            <Tabs
              className="mt-9"
              items={[
                {
                  id: 'ingredients',
                  label: t('product.ingredients'),
                  content: (
                    <ul className="space-y-2">
                      {product.ingredients.map((entry) => (
                        <li key={entry} className="flex gap-2.5">
                          <FiCheck aria-hidden="true" className="mt-0.5 shrink-0 text-gold" />
                          {entry}
                        </li>
                      ))}
                    </ul>
                  ),
                },
                {
                  id: 'benefits',
                  label: t('product.benefits'),
                  content: (
                    <ul className="space-y-2">
                      {product.benefits.map((entry) => (
                        <li key={entry} className="flex gap-2.5">
                          <FiCheck aria-hidden="true" className="mt-0.5 shrink-0 text-gold" />
                          {entry}
                        </li>
                      ))}
                    </ul>
                  ),
                },
                {
                  id: 'ritual',
                  label: t('product.ritual'),
                  content: (
                    <ol className="space-y-4">
                      {product.ritual.map((step, index) => (
                        <li key={step.step} className="flex gap-4">
                          <span className="flex h-7 w-7 shrink-0 items-center justify-center rounded-full border border-gold/40 font-display text-xs text-gold-deep">
                            {index + 1}
                          </span>
                          <span>
                            <span className="block font-medium text-dark-brown">{step.step}</span>
                            <span className="block">{step.detail}</span>
                          </span>
                        </li>
                      ))}
                    </ol>
                  ),
                },
              ]}
            />
          </div>
        </div>
      </div>

      {/* Story band */}
      <section className="bg-sand/45 py-16">
        <div className="container-au max-w-3xl text-center">
          <p className="eyebrow">{t('home.heritageEyebrow')}</p>
          <p className="mt-5 font-display text-2xl leading-relaxed text-dark-brown md:text-3xl">
            {product.story}
          </p>
        </div>
      </section>

      {/* Reviews */}
      <section className="container-au py-16 lg:py-20">
        <SectionHeading
          align="center"
          eyebrow={t('product.reviewsEyebrow')}
          title={t('product.reviewsTitle')}
        />
        <div className="mt-10 grid gap-5 md:grid-cols-3">
          {(reviews.data ?? []).slice(0, 3).map((review) => (
            <figure key={review.id} className="rounded-lg border border-line bg-white p-6">
              <Rating value={review.rating} />
              <blockquote className="mt-4 text-sm leading-relaxed text-muted">
                “{review.body}”
              </blockquote>
              <figcaption className="mt-5 flex items-center gap-3 border-t border-line pt-4">
                <span className="flex h-9 w-9 items-center justify-center rounded-full bg-sand text-[11px] font-semibold text-gold-deep">
                  {review.initials}
                </span>
                <span>
                  <span className="block text-sm text-dark-brown">{review.author}</span>
                  {review.verified && (
                    <span className="block text-[10px] uppercase tracking-[0.14em] text-muted">
                      {t('product.verified')}
                    </span>
                  )}
                </span>
              </figcaption>
            </figure>
          ))}
        </div>
      </section>

      {/* Related */}
      <section className="container-au pb-20">
        <SectionHeading
          eyebrow={t('product.relatedEyebrow')}
          title={t('product.relatedTitle')}
          action={
            <Link
              to="/boutique"
              className="text-[11px] uppercase tracking-[0.16em] text-amber hover:text-gold"
            >
              {t('common.viewAll')}
            </Link>
          }
        />
        <ProductGrid
          className="mt-10"
          products={related.data ?? []}
          loading={related.isLoading}
          skeletonCount={4}
          columns={4}
        />
      </section>
    </>
  )
}

export default ProductDetail
