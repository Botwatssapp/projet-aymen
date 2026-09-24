import { useState } from 'react'
import { useTranslation } from 'react-i18next'
import { FiPlus, FiSearch } from 'react-icons/fi'
import { ProductImage } from '@/components/ui/ProductImage'
import { AdminHeading, AdminPanel, AdminTable } from './components'
import { CATEGORY_LABELS, products } from '@/data/products'
import { formatPrice, localeKey } from '@/lib/utils'

export function AdminProducts() {
  const { t, i18n } = useTranslation()
  const locale = localeKey(i18n.language)
  const [term, setTerm] = useState('')

  const rows = products.filter((product) =>
    `${product.name} ${product.collection}`.toLowerCase().includes(term.trim().toLowerCase()),
  )

  return (
    <>
      <AdminHeading
        title={t('admin.catalog')}
        subtitle={`${products.length} ${t('admin.product').toLowerCase()}`}
        action={
          <button
            type="button"
            className="flex items-center gap-2 rounded-full bg-linear-to-r from-[#c79a2f] to-gold px-5 py-2 text-[10px] font-semibold uppercase tracking-[0.16em] text-[#1d1512] transition-transform hover:-translate-y-px"
          >
            <FiPlus size={13} aria-hidden="true" />
            {t('admin.product')}
          </button>
        }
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
