import { useEffect, useMemo, useRef, useState } from 'react'
import { useQuery } from '@tanstack/react-query'
import { useNavigate } from 'react-router-dom'
import { useTranslation } from 'react-i18next'
import { FiSearch, FiX } from 'react-icons/fi'
import { fetchProducts } from '@/api/products'
import { USE_MOCKS } from '@/api/client'
import { ProductImage } from '@/components/ui/ProductImage'
import { Price } from '@/components/ui/Price'
import { LoadingSpinner } from '@/components/ui/Feedback'
import { products as mockProducts } from '@/data/products'
import { useEscapeKey, useLockBodyScroll } from '@/hooks/useUi'
import { useUiStore } from '@/store/ui'
import type { Product } from '@/types'

/** Inline search field used in the boutique toolbar. */
export function SearchField({
  value,
  onChange,
  placeholder,
}: {
  value: string
  onChange: (value: string) => void
  placeholder?: string
}) {
  const { t } = useTranslation()
  return (
    <div className="flex flex-1 items-center gap-2.5 text-muted">
      <FiSearch aria-hidden="true" />
      <input
        type="search"
        value={value}
        onChange={(event) => onChange(event.target.value)}
        placeholder={placeholder ?? t('shop.searchPlaceholder')}
        aria-label={t('common.search')}
        className="w-full bg-transparent text-sm text-ink outline-none placeholder:text-muted/70"
      />
    </div>
  )
}

/** Full-screen search overlay triggered from the navbar. */
export function SearchOverlay() {
  const { t } = useTranslation()
  const navigate = useNavigate()
  const open = useUiStore((state) => state.searchOpen)
  const toggleSearch = useUiStore((state) => state.toggleSearch)
  const [term, setTerm] = useState('')
  const inputRef = useRef<HTMLInputElement>(null)

  useLockBodyScroll(open)
  useEscapeKey(open, () => toggleSearch(false))

  useEffect(() => {
    if (open) {
      setTerm('')
      const timer = setTimeout(() => inputRef.current?.focus(), 60)
      return () => clearTimeout(timer)
    }
  }, [open])

  const query = term.trim()
  const searchEnabled = !USE_MOCKS && query.length >= 2

  const { data: apiResults, isFetching: isSearching } = useQuery({
    queryKey: ['search-overlay', query],
    queryFn: () => fetchProducts({ search: query, pageSize: 5 }),
    enabled: searchEnabled,
    staleTime: 20_000,
  })

  const results: Product[] = useMemo(() => {
    if (query.length < 2) return []
    if (!USE_MOCKS) {
      return apiResults?.items ?? []
    }
    const lowered = query.toLowerCase()
    return mockProducts
      .filter((product) =>
        `${product.name} ${product.tagline} ${product.collection}`.toLowerCase().includes(lowered),
      )
      .slice(0, 5)
  }, [apiResults?.items, query])

  if (!open) return null

  return (
    <div className="fixed inset-0 z-[90] bg-cream/97 backdrop-blur-sm">
      <div className="container-au flex h-full flex-col pt-8 pb-12">
        <div className="flex justify-end">
          <button
            type="button"
            onClick={() => toggleSearch(false)}
            aria-label={t('nav.close')}
            className="rounded-full p-2.5 text-muted transition-colors hover:bg-sand hover:text-dark-brown"
          >
            <FiX size={20} />
          </button>
        </div>

        <div className="mx-auto mt-10 w-full max-w-2xl">
          <label htmlFor="global-search" className="eyebrow mb-4 block text-center">
            {t('nav.search')}
          </label>
          <div className="flex items-center gap-3 border-b border-gold/50 pb-4">
            <FiSearch aria-hidden="true" className="text-gold" size={20} />
            <input
              id="global-search"
              ref={inputRef}
              type="search"
              value={term}
              onChange={(event) => setTerm(event.target.value)}
              placeholder={t('shop.searchPlaceholder')}
              className="w-full bg-transparent font-display text-2xl text-dark-brown outline-none placeholder:text-muted/50"
            />
          </div>

          <ul className="mt-6 space-y-2">
            {searchEnabled && isSearching && results.length === 0 && (
              <li className="flex justify-center py-8">
                <LoadingSpinner label={t('common.loading')} className="text-muted" />
              </li>
            )}
            {results.map((product) => (
              <li key={product.id}>
                <button
                  type="button"
                  onClick={() => {
                    toggleSearch(false)
                    navigate(`/produit/${product.slug}`)
                  }}
                  className="flex w-full items-center gap-4 rounded-md border border-transparent p-3 text-start transition-colors hover:border-line hover:bg-white"
                >
                  <span className="h-14 w-14 shrink-0 overflow-hidden rounded-md bg-sand">
                    <ProductImage vessel={product.vessel} hue={product.hue} showLabel={false} />
                  </span>
                  <span className="flex-1">
                    <span className="block font-display text-base">{product.name}</span>
                    <span className="block text-xs text-muted">{product.tagline}</span>
                  </span>
                  <Price amount={product.price} size="sm" />
                </button>
              </li>
            ))}
            {term.trim().length >= 2 && results.length === 0 && (
              <li className="py-6 text-center text-sm text-muted">{t('shop.emptyTitle')}</li>
            )}
          </ul>
        </div>
      </div>
    </div>
  )
}

export default SearchOverlay
