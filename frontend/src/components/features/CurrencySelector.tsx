import { useCallback, useRef, useState } from 'react'
import { useTranslation } from 'react-i18next'
import { FiChevronDown } from 'react-icons/fi'
import { useOnClickOutside } from '@/hooks/useUi'
import { useUiStore } from '@/store/ui'
import { cn } from '@/lib/utils'
import type { CurrencyCode } from '@/types'

const CURRENCIES: { code: CurrencyCode; label: string; symbol: string }[] = [
  { code: 'MAD', label: 'Dirham marocain', symbol: 'DH' },
  { code: 'EUR', label: 'Euro', symbol: '€' },
  { code: 'USD', label: 'US Dollar', symbol: '$' },
]

interface CurrencySelectorProps {
  className?: string
  tone?: 'light' | 'dark'
}

export function CurrencySelector({ className, tone = 'light' }: CurrencySelectorProps) {
  const { t } = useTranslation()
  const currency = useUiStore((state) => state.currency)
  const setCurrency = useUiStore((state) => state.setCurrency)
  const [open, setOpen] = useState(false)
  const ref = useRef<HTMLDivElement>(null)

  const close = useCallback(() => setOpen(false), [])
  useOnClickOutside(ref, close, open)

  return (
    <div ref={ref} className={cn('relative', className)}>
      <button
        type="button"
        onClick={() => setOpen((value) => !value)}
        aria-haspopup="listbox"
        aria-expanded={open}
        aria-label={t('common.currency')}
        className={cn(
          'flex items-center gap-1.5 rounded-full px-2.5 py-1.5 text-[11px] font-medium uppercase tracking-[0.14em] transition-colors',
          tone === 'dark' ? 'text-cream/70 hover:text-gold' : 'text-muted hover:text-dark-brown',
        )}
      >
        {currency}
        <FiChevronDown size={12} aria-hidden="true" />
      </button>

      {open && (
        <ul
          role="listbox"
          aria-label={t('common.currency')}
          className="animate-scale-in absolute end-0 top-full z-50 mt-2 w-44 overflow-hidden rounded-md border border-line bg-white py-1 shadow-lift"
        >
          {CURRENCIES.map((entry) => (
            <li key={entry.code}>
              <button
                type="button"
                role="option"
                aria-selected={entry.code === currency}
                onClick={() => {
                  setCurrency(entry.code)
                  setOpen(false)
                }}
                className={cn(
                  'flex w-full items-center justify-between px-3.5 py-2 text-start text-xs transition-colors hover:bg-sand/60',
                  entry.code === currency ? 'text-amber' : 'text-muted',
                )}
              >
                {entry.label}
                <span className="font-medium">{entry.symbol}</span>
              </button>
            </li>
          ))}
        </ul>
      )}
    </div>
  )
}

export default CurrencySelector
