import { useTranslation } from 'react-i18next'
import { FiChevronLeft, FiChevronRight } from 'react-icons/fi'
import { cn } from '@/lib/utils'

interface PaginationProps {
  page: number
  totalPages: number
  onChange: (page: number) => void
  className?: string
}

export function Pagination({ page, totalPages, onChange, className }: PaginationProps) {
  const { t } = useTranslation()
  if (totalPages <= 1) return null

  const pages = Array.from({ length: totalPages }, (_, index) => index + 1)

  return (
    <nav aria-label={t('common.page')} className={cn('flex items-center justify-center gap-2', className)}>
      <button
        type="button"
        onClick={() => onChange(page - 1)}
        disabled={page <= 1}
        aria-label={t('common.previous')}
        className="flex h-9 w-9 items-center justify-center rounded-full border border-line bg-white text-muted transition-colors hover:border-gold hover:text-dark-brown disabled:opacity-35"
      >
        <FiChevronLeft className="rtl:rotate-180" size={15} />
      </button>

      {pages.map((entry) => (
        <button
          key={entry}
          type="button"
          onClick={() => onChange(entry)}
          aria-current={entry === page ? 'page' : undefined}
          className={cn(
            'h-9 w-9 rounded-full text-sm transition-all duration-300',
            entry === page
              ? 'bg-gold font-medium text-deep-brown shadow-gold'
              : 'border border-line bg-white text-muted hover:border-gold hover:text-dark-brown',
          )}
        >
          {entry}
        </button>
      ))}

      <button
        type="button"
        onClick={() => onChange(page + 1)}
        disabled={page >= totalPages}
        aria-label={t('common.next')}
        className="flex h-9 w-9 items-center justify-center rounded-full border border-line bg-white text-muted transition-colors hover:border-gold hover:text-dark-brown disabled:opacity-35"
      >
        <FiChevronRight className="rtl:rotate-180" size={15} />
      </button>
    </nav>
  )
}

export default Pagination
