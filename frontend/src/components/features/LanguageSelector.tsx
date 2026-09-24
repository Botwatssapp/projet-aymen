import { useCallback, useRef, useState } from 'react'
import { useTranslation } from 'react-i18next'
import { FiChevronDown, FiGlobe } from 'react-icons/fi'
import { SUPPORTED_LOCALES } from '@/i18n'
import { useOnClickOutside } from '@/hooks/useUi'
import { useUiStore } from '@/store/ui'
import { cn } from '@/lib/utils'

interface LanguageSelectorProps {
  className?: string
  tone?: 'light' | 'dark'
}

export function LanguageSelector({ className, tone = 'light' }: LanguageSelectorProps) {
  const { t } = useTranslation()
  const language = useUiStore((state) => state.language)
  const setLanguage = useUiStore((state) => state.setLanguage)
  const [open, setOpen] = useState(false)
  const ref = useRef<HTMLDivElement>(null)

  const close = useCallback(() => setOpen(false), [])
  useOnClickOutside(ref, close, open)

  const current = SUPPORTED_LOCALES.find((entry) => entry.code === language)

  return (
    <div ref={ref} className={cn('relative', className)}>
      <button
        type="button"
        onClick={() => setOpen((value) => !value)}
        aria-haspopup="listbox"
        aria-expanded={open}
        aria-label={t('common.language')}
        className={cn(
          'flex items-center gap-1.5 rounded-full px-2.5 py-1.5 text-[11px] font-medium uppercase tracking-[0.14em] transition-colors',
          tone === 'dark'
            ? 'text-cream/70 hover:text-gold'
            : 'text-muted hover:text-dark-brown',
        )}
      >
        <FiGlobe size={13} aria-hidden="true" />
        {current?.short}
        <FiChevronDown size={12} aria-hidden="true" />
      </button>

      {open && (
        <ul
          role="listbox"
          aria-label={t('common.language')}
          className="animate-scale-in absolute end-0 top-full z-50 mt-2 w-36 overflow-hidden rounded-md border border-line bg-white py-1 shadow-lift"
        >
          {SUPPORTED_LOCALES.map((entry) => (
            <li key={entry.code}>
              <button
                type="button"
                role="option"
                aria-selected={entry.code === language}
                onClick={() => {
                  setLanguage(entry.code)
                  setOpen(false)
                }}
                className={cn(
                  'flex w-full items-center justify-between px-3.5 py-2 text-start text-xs transition-colors hover:bg-sand/60',
                  entry.code === language ? 'text-amber' : 'text-muted',
                )}
              >
                {entry.label}
                <span className="text-[10px] tracking-widest">{entry.short}</span>
              </button>
            </li>
          ))}
        </ul>
      )}
    </div>
  )
}

export default LanguageSelector
