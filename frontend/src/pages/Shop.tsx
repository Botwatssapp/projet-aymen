import { useMemo, useState } from 'react'
import { useSearchParams } from 'react-router-dom'
import { useTranslation } from 'react-i18next'
import { FiFilter, FiX } from 'react-icons/fi'
import { Breadcrumb } from '@/components/ui/Breadcrumb'
import { Button } from '@/components/ui/Button'
import { EmptyState, ErrorState } from '@/components/ui/Feedback'
import { Pagination } from '@/components/ui/Pagination'
import { Select } from '@/components/ui/Select'
import { ProductGrid } from '@/components/features/ProductGrid'
import { SearchField } from '@/components/features/SearchBar'
import { CATEGORY_LABELS, PRICE_BOUNDS, SKIN_TYPE_LABELS } from '@/data/products'
import { useProducts } from '@/hooks/useProducts'
import { useFormatters } from '@/hooks/useUi'
import { cn, localeKey } from '@/lib/utils'
import type { ProductCategory, ProductSort, SkinType } from '@/types'

const PAGE_SIZE = 6

const SORT_OPTIONS: { value: ProductSort; labelKey: string }[] = [
  { value: 'featured', labelKey: 'shop.sortFeatured' },
  { value: 'newest', labelKey: 'shop.sortNewest' },
  { value: 'price-asc', labelKey: 'shop.sortPriceAsc' },
  { value: 'price-desc', labelKey: 'shop.sortPriceDesc' },
  { value: 'rating', labelKey: 'shop.sortRating' },
]

const CATEGORIES = Object.keys(CATEGORY_LABELS) as ProductCategory[]
const SKIN_TYPES = Object.keys(SKIN_TYPE_LABELS) as SkinType[]

export function Shop() {
  const { t, i18n } = useTranslation()
  const { price } = useFormatters()
  const locale = localeKey(i18n.language)
  const [searchParams, setSearchParams] = useSearchParams()
  const [filtersOpen, setFiltersOpen] = useState(false)

  const category = searchParams.get('categorie') as ProductCategory | null
  const skinType = searchParams.get('peau') as SkinType | null
  const search = searchParams.get('q') ?? ''
  const sort = (searchParams.get('tri') as ProductSort | null) ?? 'featured'
  const maxPriceSlider = Number(searchParams.get('max') ?? PRICE_BOUNDS.max)
  const priceFilterMax = searchParams.has('max')
    ? Number(searchParams.get('max'))
    : undefined
  const page = Number(searchParams.get('page') ?? 1)

  const query = useMemo(
    () => ({
      search,
      categories: category ? [category] : [],
      skinTypes: skinType && skinType !== 'all' ? [skinType] : [],
      maxPrice: priceFilterMax,
      sort,
      page,
      pageSize: PAGE_SIZE,
    }),
    [search, category, skinType, priceFilterMax, sort, page],
  )

  const { data, isLoading, isError, refetch } = useProducts(query)

  const update = (patch: Record<string, string | null>, resetPage = true) => {
    const next = new URLSearchParams(searchParams)
    Object.entries(patch).forEach(([key, value]) => {
      if (value === null || value === '') next.delete(key)
      else next.set(key, value)
    })
    if (resetPage) next.delete('page')
    setSearchParams(next)
  }

  const clearAll = () => setSearchParams(new URLSearchParams())
  const hasFilters = Boolean(category || skinType || search || searchParams.get('max'))

  const filters = (
    <div className="space-y-8">
      <fieldset>
        <legend className="mb-3 text-[10px] font-semibold uppercase tracking-[0.18em] text-amber">
          {t('shop.category')}
        </legend>
        <div className="space-y-2.5">
          {CATEGORIES.map((entry) => (
            <label key={entry} className="flex cursor-pointer items-center gap-2.5 text-sm text-muted">
              <input
                type="checkbox"
                checked={category === entry}
                onChange={() => update({ categorie: category === entry ? null : entry })}
                className="h-3.5 w-3.5 accent-[#D4A437]"
              />
              {CATEGORY_LABELS[entry][locale]}
            </label>
          ))}
        </div>
      </fieldset>

      <fieldset>
        <legend className="mb-3 text-[10px] font-semibold uppercase tracking-[0.18em] text-amber">
          {t('shop.skinType')}
        </legend>
        <div className="space-y-2.5">
          {SKIN_TYPES.map((entry) => (
            <label key={entry} className="flex cursor-pointer items-center gap-2.5 text-sm text-muted">
              <input
                type="radio"
                name="skin-type"
                checked={skinType === entry}
                onChange={() => update({ peau: entry })}
                className="h-3.5 w-3.5 accent-[#D4A437]"
              />
              {SKIN_TYPE_LABELS[entry][locale]}
            </label>
          ))}
        </div>
      </fieldset>

      <fieldset>
        <legend className="mb-3 text-[10px] font-semibold uppercase tracking-[0.18em] text-amber">
          {t('shop.priceRange')}
        </legend>
        <input
          type="range"
          min={PRICE_BOUNDS.min}
          max={PRICE_BOUNDS.max}
          step={50}
          value={maxPriceSlider}
          onChange={(event) => update({ max: event.target.value })}
          aria-label={t('shop.priceRange')}
          className="w-full accent-[#D4A437]"
        />
        <div className="mt-2 flex justify-between text-[10px] uppercase tracking-[0.12em] text-muted">
          <span>{price(PRICE_BOUNDS.min)}</span>
          <span>{price(maxPriceSlider)}</span>
        </div>
      </fieldset>

      {hasFilters && (
        <Button variant="ghost" size="sm" fullWidth onClick={clearAll}>
          {t('shop.clearFilters')}
        </Button>
      )}
    </div>
  )

  return (
    <div className="pattern-zellige">
      <div className="container-au py-10 lg:py-14">
        <Breadcrumb items={[{ label: t('brand.name'), to: '/' }, { label: t('shop.title') }]} />

        <header className="mt-6 max-w-2xl">
          <h1 className="font-display text-4xl text-gold-deep md:text-5xl">{t('shop.title')}</h1>
          <p className="mt-3 text-sm text-muted">{t('shop.subtitle')}</p>
        </header>

        <div className="mt-10 grid gap-10 lg:grid-cols-[210px_1fr]">
          <aside className="hidden lg:block">{filters}</aside>

          <div>
            <div className="flex flex-wrap items-center gap-3 rounded-full border border-line bg-white px-5 py-2.5">
              <SearchField value={search} onChange={(value) => update({ q: value })} />

              <button
                type="button"
                onClick={() => setFiltersOpen(true)}
                className="flex items-center gap-2 text-[11px] uppercase tracking-[0.14em] text-muted lg:hidden"
              >
                <FiFilter size={13} aria-hidden="true" />
                {t('common.filters')}
              </button>

              <div className="hidden items-center gap-2 sm:flex">
                <span className="text-[11px] uppercase tracking-[0.14em] text-muted">
                  {t('common.sort')}
                </span>
                <Select
                  aria-label={t('common.sort')}
                  value={sort}
                  onChange={(event) => update({ tri: event.target.value })}
                  options={SORT_OPTIONS.map((option) => ({
                    value: option.value,
                    label: t(option.labelKey),
                  }))}
                  className="w-40 border-0! pb-0! text-xs"
                />
              </div>

              <span className="border-s border-line ps-4 text-[11px] uppercase tracking-[0.14em] text-amber">
                {t('shop.productsCount', { count: data?.total ?? 0 })}
              </span>
            </div>

            {isError ? (
              <ErrorState className="mt-8" onRetry={() => void refetch()} />
            ) : !isLoading && (data?.items.length ?? 0) === 0 ? (
              <EmptyState
                className="mt-8"
                title={t('shop.emptyTitle')}
                description={t('shop.emptyBody')}
                action={
                  <Button variant="outline" size="sm" onClick={clearAll}>
                    {t('shop.clearFilters')}
                  </Button>
                }
              />
            ) : (
              <>
                <ProductGrid
                  className="mt-7"
                  products={data?.items ?? []}
                  loading={isLoading}
                  skeletonCount={PAGE_SIZE}
                  columns={3}
                />
                <Pagination
                  className="mt-12"
                  page={data?.page ?? 1}
                  totalPages={data?.totalPages ?? 1}
                  onChange={(next) => update({ page: String(next) }, false)}
                />
              </>
            )}
          </div>
        </div>
      </div>

      {/* Mobile filters sheet */}
      {filtersOpen && (
        <div className="fixed inset-0 z-[90] lg:hidden">
          <button
            type="button"
            aria-label={t('nav.close')}
            className="absolute inset-0 bg-deep-brown/40"
            onClick={() => setFiltersOpen(false)}
          />
          <div
            className={cn(
              'animate-drawer-left absolute inset-y-0 start-0 w-[min(20rem,85vw)] overflow-y-auto bg-cream p-6',
            )}
          >
            <div className="mb-6 flex items-center justify-between">
              <h2 className="font-display text-xl">{t('common.filters')}</h2>
              <button
                type="button"
                onClick={() => setFiltersOpen(false)}
                aria-label={t('nav.close')}
                className="rounded-full p-2 text-muted"
              >
                <FiX />
              </button>
            </div>
            {filters}
            <Button className="mt-8" fullWidth onClick={() => setFiltersOpen(false)}>
              {t('common.apply')}
            </Button>
          </div>
        </div>
      )}
    </div>
  )
}

export default Shop
