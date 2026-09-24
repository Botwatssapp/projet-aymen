import { useMemo, useState } from 'react'
import { Link } from 'react-router-dom'
import { useTranslation } from 'react-i18next'
import { Accordion } from '@/components/ui/Accordion'
import { buttonStyles } from '@/components/ui/Button'
import { LoadingSpinner } from '@/components/ui/Feedback'
import { SearchField } from '@/components/features/SearchBar'
import { useFaq } from '@/hooks/useContent'
import { cn, slugify } from '@/lib/utils'

export function Faq() {
  const { t } = useTranslation()
  const { data, isLoading } = useFaq()
  const [term, setTerm] = useState('')
  const [group, setGroup] = useState<string | null>(null)

  const entries = data ?? []
  const groups = useMemo(
    () => Array.from(new Set(entries.map((entry) => entry.group))),
    [entries],
  )

  const filtered = entries.filter((entry) => {
    if (group && entry.group !== group) return false
    if (!term.trim()) return true
    const haystack = `${entry.question} ${entry.answer}`.toLowerCase()
    return haystack.includes(term.trim().toLowerCase())
  })

  return (
    <div className="container-au py-12 lg:py-16">
      <header className="mx-auto max-w-2xl text-center">
        <p className="eyebrow">{t('pages.faq')}</p>
        <h1 className="mt-4 font-display text-4xl md:text-5xl">{t('faq.title')}</h1>
        <p className="mt-3 text-sm text-muted">{t('faq.subtitle')}</p>
      </header>

      <div className="mx-auto mt-10 max-w-2xl">
        <div className="flex items-center gap-3 rounded-full border border-line bg-white px-5 py-3">
          <SearchField value={term} onChange={setTerm} placeholder={t('common.search')} />
        </div>

        <div className="mt-5 flex flex-wrap justify-center gap-2">
          <button
            type="button"
            onClick={() => setGroup(null)}
            aria-pressed={group === null}
            className={cn(
              'rounded-full border px-4 py-1.5 text-[11px] uppercase tracking-[0.14em] transition-colors',
              group === null
                ? 'border-gold bg-gold text-deep-brown'
                : 'border-line bg-white text-muted hover:border-gold/50',
            )}
          >
            {t('common.viewAll')}
          </button>
          {groups.map((entry) => (
            <button
              key={entry}
              type="button"
              onClick={() => setGroup(entry)}
              aria-pressed={group === entry}
              className={cn(
                'rounded-full border px-4 py-1.5 text-[11px] uppercase tracking-[0.14em] transition-colors',
                group === entry
                  ? 'border-gold bg-gold text-deep-brown'
                  : 'border-line bg-white text-muted hover:border-gold/50',
              )}
            >
              {entry}
            </button>
          ))}
        </div>

        {isLoading ? (
          <div className="mt-10 flex justify-center">
            <LoadingSpinner />
          </div>
        ) : (
          <Accordion
            className="mt-9"
            multiple
            items={filtered.map((entry) => ({
              id: slugify(entry.question),
              title: entry.question,
              content: entry.answer,
            }))}
          />
        )}

        <div className="mt-14 rounded-[1.5rem] border border-sand-deep bg-sand/50 p-9 text-center">
          <h2 className="font-display text-2xl">{t('faq.stillQuestions')}</h2>
          <Link to="/contact" className={`${buttonStyles('primary', 'md')} mt-6`}>
            {t('faq.contactUs')}
          </Link>
        </div>
      </div>
    </div>
  )
}

export default Faq
