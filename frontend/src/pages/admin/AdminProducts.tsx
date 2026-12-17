import { useEffect, useState } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { useTranslation } from 'react-i18next'
import { FiSearch } from 'react-icons/fi'
import { USE_MOCKS } from '@/api/client'
import {
  addProductImage,
  createAdminProduct,
  createProductVariant,
  fetchAdminCategories,
  fetchAdminProductDetail,
  fetchAdminProductsPage,
  patchAdminProduct,
  patchProductVariant,
  uploadAdminMedia,
} from '@/api/adminCatalog'
import { Button } from '@/components/ui/Button'
import { Input } from '@/components/ui/Input'
import { EmptyState, ErrorState, LoadingSpinner } from '@/components/ui/Feedback'
import { AdminHeading, AdminPanel, AdminTable } from './components'
import { CATEGORY_LABELS, products } from '@/data/products'
import { formatPrice, localeKey } from '@/lib/utils'
import { ProductImage } from '@/components/ui/ProductImage'

export function AdminProducts() {
  const { t, i18n } = useTranslation()
  const locale = localeKey(i18n.language)
  const [term, setTerm] = useState('')
  const [page, setPage] = useState(1)
  const [showCreate, setShowCreate] = useState(false)
  const [newName, setNewName] = useState('')
  const [newPrice, setNewPrice] = useState('')
  const [selectedId, setSelectedId] = useState<string | null>(null)
  const [editName, setEditName] = useState('')
  const [editPrice, setEditPrice] = useState('')
  const [editPublished, setEditPublished] = useState(false)
  const [variantName, setVariantName] = useState('')
  const [variantSku, setVariantSku] = useState('')
  const [editCategoryIds, setEditCategoryIds] = useState<number[]>([])
  const [imageBusy, setImageBusy] = useState(false)
  const [imageError, setImageError] = useState<string | null>(null)
  const client = useQueryClient()

  const categoriesQuery = useQuery({
    queryKey: ['admin', 'categories'],
    queryFn: fetchAdminCategories,
    enabled: !USE_MOCKS,
  })

  const detailQuery = useQuery({
    queryKey: ['admin', 'products', 'detail', selectedId],
    queryFn: () => fetchAdminProductDetail(selectedId!),
    enabled: Boolean(selectedId) && !USE_MOCKS,
  })

  const patchMutation = useMutation({
    mutationFn: () =>
      patchAdminProduct(selectedId!, {
        name: editName.trim(),
        price: Number(editPrice),
        is_published: editPublished,
        category_ids: editCategoryIds,
      }),
    onSuccess: () => {
      void client.invalidateQueries({ queryKey: ['admin', 'products'] })
      if (selectedId) void detailQuery.refetch()
    },
  })

  const variantMutation = useMutation({
    mutationFn: () =>
      createProductVariant(selectedId!, {
        name: variantName.trim(),
        sku: variantSku.trim(),
      }),
    onSuccess: () => {
      setVariantName('')
      setVariantSku('')
      if (selectedId) void detailQuery.refetch()
    },
  })

  const createMutation = useMutation({
    mutationFn: () => createAdminProduct({ name: newName.trim(), price: Number(newPrice) }),
    onSuccess: () => {
      setShowCreate(false)
      setNewName('')
      setNewPrice('')
      void client.invalidateQueries({ queryKey: ['admin', 'products'] })
    },
  })

  const listQuery = useQuery({
    queryKey: ['admin', 'products', page, term],
    queryFn: () => fetchAdminProductsPage({ page, per_page: 20, q: term || undefined }),
    enabled: !USE_MOCKS,
  })

  useEffect(() => {
    if (!detailQuery.data || !categoriesQuery.data) return
    const slugs =
      (detailQuery.data as { categories?: { slug: string }[] }).categories?.map((c) => c.slug) ?? []
    setEditCategoryIds(categoriesQuery.data.filter((c) => slugs.includes(c.slug)).map((c) => c.id))
  }, [detailQuery.data, categoriesQuery.data])

  if (!USE_MOCKS) {
    if (listQuery.isLoading) {
      return (
        <div className="flex justify-center py-20">
          <LoadingSpinner label={t('common.loading')} className="text-[#e7dccb]/70" />
        </div>
      )
    }

    if (listQuery.isError) {
      return (
        <ErrorState
          onRetry={() => void listQuery.refetch()}
          className="border-white/10 bg-[#211814] text-[#e7dccb]"
        />
      )
    }

    const rows = listQuery.data?.items ?? []
    const meta = listQuery.data?.meta

    const lastPage = meta?.last_page ?? 1

    if (rows.length === 0 && !listQuery.isFetching) {
      return (
        <>
          <AdminHeading
            title={t('admin.catalog')}
            action={
              <Button size="sm" onClick={() => setShowCreate((v) => !v)}>
                {t('admin.addProduct', { defaultValue: 'Nouveau produit' })}
              </Button>
            }
          />
          <EmptyState
            title={t('admin.catalogEmpty', { defaultValue: 'Aucun produit' })}
            className="border-white/10 bg-[#211814] text-[#e7dccb]"
          />
        </>
      )
    }

    return (
      <>
        <AdminHeading
          title={t('admin.catalog')}
          subtitle={`${meta?.total ?? rows.length} ${t('admin.product').toLowerCase()}`}
          action={
            <Button size="sm" onClick={() => setShowCreate((v) => !v)}>
              {t('admin.addProduct', { defaultValue: 'Nouveau produit' })}
            </Button>
          }
        />

        {showCreate && (
          <AdminPanel>
            <div className="grid gap-3 sm:grid-cols-3">
              <Input
                value={newName}
                onChange={(e) => setNewName(e.target.value)}
                placeholder={t('admin.productName', { defaultValue: 'Nom' })}
                className="border-white/10 bg-[#211814] text-[#e7dccb]"
              />
              <Input
                value={newPrice}
                onChange={(e) => setNewPrice(e.target.value)}
                placeholder={t('common.price')}
                className="border-white/10 bg-[#211814] text-[#e7dccb]"
              />
              <Button
                size="sm"
                loading={createMutation.isPending}
                disabled={!newName.trim() || !newPrice}
                onClick={() => createMutation.mutate()}
              >
                {t('common.save')}
              </Button>
            </div>
          </AdminPanel>
        )}

        <AdminPanel>
          <div className="mb-6 flex items-center gap-2.5 rounded-full border border-white/8 px-4 py-2.5 text-[#e7dccb]/50">
            <FiSearch size={14} aria-hidden="true" />
            <input
              value={term}
              onChange={(event) => {
                setTerm(event.target.value)
                setPage(1)
              }}
              placeholder={t('shop.searchPlaceholder')}
              aria-label={t('common.search')}
              className="w-full bg-transparent text-sm text-[#e7dccb] outline-none placeholder:text-[#e7dccb]/30"
            />
          </div>

          <AdminTable
            headers={[t('admin.product'), t('shop.category'), t('common.reviews'), t('common.price')]}
          >
            {rows.map((product) => (
              <tr
                key={product.id}
                className="cursor-pointer hover:bg-white/5"
                onClick={() => {
                  setSelectedId(product.id)
                  setEditName(product.name)
                  setEditPrice(String(product.price))
                  setEditPublished(true)
                  setEditCategoryIds([])
                }}
              >
                <td className="py-3.5">
                  <span className="block text-[#e7dccb]">{product.name}</span>
                  <span className="block text-[10px] text-[#e7dccb]/35">{product.slug}</span>
                </td>
                <td className="py-3.5 text-[#e7dccb]/60">
                  {product.categories?.[0]?.name ?? '—'}
                </td>
                <td className="py-3.5 text-[#e7dccb]/60">
                  {(product.rating_avg ?? 0).toFixed(1)} · {product.reviews_count ?? 0}
                </td>
                <td className="py-3.5 text-end text-gold">
                  {formatPrice(product.price, product.currency === 'EUR' ? 'EUR' : 'MAD')}
                </td>
              </tr>
            ))}
          </AdminTable>
          {lastPage > 1 && (
            <div className="mt-4 flex items-center justify-end gap-2">
              <Button size="sm" variant="outline" disabled={page <= 1} onClick={() => setPage((p) => p - 1)}>
                {t('common.previous', { defaultValue: 'Précédent' })}
              </Button>
              <span className="text-[10px] text-[#e7dccb]/45">
                {page} / {lastPage}
              </span>
              <Button
                size="sm"
                variant="outline"
                disabled={page >= lastPage}
                onClick={() => setPage((p) => p + 1)}
              >
                {t('common.next', { defaultValue: 'Suivant' })}
              </Button>
            </div>
          )}
        </AdminPanel>

        {selectedId && (
          <div className="mt-6">
            <AdminPanel>
              <h2 className="mb-3 text-sm uppercase tracking-[0.14em] text-[#e7dccb]/50">
                {t('admin.editProduct', { defaultValue: 'Modifier le produit' })}
              </h2>
              <div className="grid gap-3 sm:grid-cols-3">
                <Input
                  value={editName}
                  onChange={(e) => setEditName(e.target.value)}
                  className="border-white/10 bg-[#211814] text-[#e7dccb]"
                />
                <Input
                  value={editPrice}
                  onChange={(e) => setEditPrice(e.target.value)}
                  className="border-white/10 bg-[#211814] text-[#e7dccb]"
                />
                <label className="flex items-center gap-2 text-sm text-[#e7dccb]/70">
                  <input
                    type="checkbox"
                    checked={editPublished}
                    onChange={(e) => setEditPublished(e.target.checked)}
                  />
                  {t('admin.published', { defaultValue: 'Publié' })}
                </label>
              </div>
              {categoriesQuery.data && categoriesQuery.data.length > 0 && (
                <div className="mt-4 flex flex-wrap gap-2">
                  {categoriesQuery.data.map((cat) => {
                    const checked = editCategoryIds.includes(cat.id)
                    return (
                      <label key={cat.id} className="flex items-center gap-1 text-xs text-[#e7dccb]/70">
                        <input
                          type="checkbox"
                          checked={checked}
                          onChange={() => {
                            setEditCategoryIds((prev) =>
                              checked ? prev.filter((id) => id !== cat.id) : [...prev, cat.id],
                            )
                          }}
                        />
                        {cat.name}
                      </label>
                    )
                  })}
                </div>
              )}

              <Button
                className="mt-3"
                size="sm"
                loading={patchMutation.isPending}
                disabled={!editName.trim() || !editPrice}
                onClick={() => patchMutation.mutate()}
              >
                {t('common.save')}
              </Button>

              <div className="mt-5 border-t border-white/10 pt-4">
                <h3 className="mb-2 text-xs uppercase tracking-[0.12em] text-[#e7dccb]/40">
                  {t('admin.productImages', { defaultValue: 'Images' })}
                </h3>
                <input
                  type="file"
                  accept="image/jpeg,image/png,image/webp,image/avif"
                  disabled={imageBusy}
                  onChange={(e) => {
                    const file = e.target.files?.[0]
                    if (!file || !selectedId) return
                    if (file.size > 5 * 1024 * 1024) {
                      setImageError(t('admin.imageTooLarge', { defaultValue: 'Fichier trop volumineux (max 5 Mo).' }))
                      return
                    }
                    setImageBusy(true)
                    setImageError(null)
                    void uploadAdminMedia(file)
                      .then((media) => addProductImage(selectedId, { media_id: media.id, is_primary: true }))
                      .then(() => detailQuery.refetch())
                      .catch((err: Error) => setImageError(err.message))
                      .finally(() => {
                        setImageBusy(false)
                        e.target.value = ''
                      })
                  }}
                  className="text-xs text-[#e7dccb]/60"
                />
                {imageBusy && <p className="mt-1 text-xs text-[#e7dccb]/45">{t('common.loading')}</p>}
                {imageError && <p className="mt-1 text-xs text-[#e08b76]">{imageError}</p>}
                <ul className="mt-2 flex flex-wrap gap-2">
                  {(
                    (detailQuery.data as { images?: { url: string; is_primary?: boolean }[] } | undefined)?.images ??
                    []
                  ).map((img) => (
                    <li key={img.url} className="h-16 w-16 overflow-hidden rounded border border-white/10">
                      <img src={img.url} alt="" className="h-full w-full object-cover" />
                    </li>
                  ))}
                </ul>
              </div>

              {(
                detailQuery.data as { variants?: { id: string; label: string; sku: string; is_active?: boolean }[] }
              )?.variants && (
                <ul className="mt-4 space-y-2 text-sm text-[#e7dccb]/80">
                  {(detailQuery.data as { variants: { id: string; label: string; sku: string; is_active?: boolean }[] }).variants.map(
                    (variant) => (
                      <li key={variant.id} className="flex flex-wrap items-center justify-between gap-2">
                        <span>
                          {variant.label} — <span className="text-[#e7dccb]/45">{variant.sku}</span>
                        </span>
                        <Button
                          size="sm"
                          variant="outline"
                          onClick={() => {
                            void patchProductVariant(variant.id, { is_active: !variant.is_active }).then(() =>
                              detailQuery.refetch(),
                            )
                          }}
                        >
                          {variant.is_active
                            ? t('admin.deactivate', { defaultValue: 'Désactiver' })
                            : t('admin.activate', { defaultValue: 'Activer' })}
                        </Button>
                      </li>
                    ),
                  )}
                </ul>
              )}

              <h3 className="mb-2 mt-5 text-xs uppercase tracking-[0.12em] text-[#e7dccb]/40">
                {t('admin.addVariant', { defaultValue: 'Nouvelle variante' })}
              </h3>
              <div className="grid gap-3 sm:grid-cols-3">
                <Input
                  value={variantName}
                  onChange={(e) => setVariantName(e.target.value)}
                  placeholder={t('admin.variantName', { defaultValue: 'Nom variante' })}
                  className="border-white/10 bg-[#211814] text-[#e7dccb]"
                />
                <Input
                  value={variantSku}
                  onChange={(e) => setVariantSku(e.target.value)}
                  placeholder="SKU"
                  className="border-white/10 bg-[#211814] text-[#e7dccb]"
                />
                <Button
                  size="sm"
                  loading={variantMutation.isPending}
                  disabled={!variantName.trim() || !variantSku.trim()}
                  onClick={() => variantMutation.mutate()}
                >
                  {t('common.add', { defaultValue: 'Ajouter' })}
                </Button>
              </div>
            </AdminPanel>
          </div>
        )}
      </>
    )
  }

  const rows = products.filter((product) =>
    `${product.name} ${product.collection}`.toLowerCase().includes(term.trim().toLowerCase()),
  )

  return (
    <>
      <AdminHeading
        title={t('admin.catalog')}
        subtitle={`${products.length} ${t('admin.product').toLowerCase()}`}
      />

      <AdminPanel>
        <div className="mb-6 flex items-center gap-2.5 rounded-full border border-white/8 px-4 py-2.5 text-[#e7dccb]/50">
          <FiSearch size={14} aria-hidden="true" />
          <input
            value={term}
            onChange={(event) => setTerm(event.target.value)}
            placeholder={t('shop.searchPlaceholder')}
            aria-label={t('common.search')}
            className="w-full bg-transparent text-sm text-[#e7dccb] outline-none placeholder:text-[#e7dccb]/30"
          />
        </div>

        <AdminTable
          headers={[
            t('admin.product'),
            t('shop.category'),
            t('admin.stock'),
            t('common.reviews'),
            t('common.price'),
          ]}
        >
          {rows.map((product) => (
            <tr key={product.id}>
              <td className="py-3.5">
                <div className="flex items-center gap-3">
                  <span className="h-11 w-10 shrink-0 overflow-hidden rounded-md bg-black/20">
                    <ProductImage vessel={product.vessel} hue={product.hue} showLabel={false} />
                  </span>
                  <span>
                    <span className="block text-[#e7dccb]">{product.name}</span>
                    <span className="block text-[10px] text-[#e7dccb]/35">
                      {product.variants.length} variantes
                    </span>
                  </span>
                </div>
              </td>
              <td className="py-3.5 text-[#e7dccb]/60">
                {CATEGORY_LABELS[product.category][locale]}
              </td>
              <td className="py-3.5">
                <span className={product.stock < 20 ? 'text-[#e08b76]' : 'text-[#8dc194]'}>
                  {product.stock}
                </span>
              </td>
              <td className="py-3.5 text-[#e7dccb]/60">
                {product.rating.toFixed(1)} · {product.reviewCount}
              </td>
              <td className="py-3.5 text-end text-gold">{formatPrice(product.price, 'MAD')}</td>
            </tr>
          ))}
        </AdminTable>
      </AdminPanel>
    </>
  )
}

export default AdminProducts