import { useState } from 'react'
import type { FormEvent } from 'react'
import { useTranslation } from 'react-i18next'
import { FiArrowRight } from 'react-icons/fi'
import { useNewsletterMutation } from '@/hooks/useContent'
import { cn } from '@/lib/utils'

interface NewsletterFormProps {
  className?: string
  tone?: 'light' | 'dark'
  compact?: boolean
}

export function NewsletterForm({ className, tone = 'light', compact = false }: NewsletterFormProps) {
  const { t } = useTranslation()
  const [email, setEmail] = useState('')
  const [done, setDone] = useState(false)
  const mutation = useNewsletterMutation()

  const onSubmit = (event: FormEvent<HTMLFormElement>) => {
    event.preventDefault()
    if (!email.includes('@')) return
    mutation.mutate(email, {
      onSuccess: () => {
        setDone(true)
        setEmail('')
      },
    })
  }

  if (done) {
    return (
      <p
        role="status"
        className={cn('text-sm', tone === 'dark' ? 'text-gold' : 'text-success', className)}
      >
        {t('home.newsletterSuccess')}
      </p>
    )
  }

  return (
    <form onSubmit={onSubmit} className={cn('w-full', className)}>
      <div
        className={cn(
          'flex items-center gap-2 rounded-full border p-1.5 ps-5',
          tone === 'dark' ? 'border-cream/25 bg-white/8' : 'border-line bg-white',
        )}
      >
        <label htmlFor="newsletter-email" className="sr-only">
          {t('common.email')}
        </label>
        <input
          id="newsletter-email"
          type="email"
          required
          value={email}
          onChange={(event) => setEmail(event.target.value)}
          placeholder={t('home.newsletterPlaceholder')}
          className={cn(
            'w-full bg-transparent text-sm outline-none',
            tone === 'dark'
              ? 'text-cream placeholder:text-cream/45'
              : 'text-ink placeholder:text-muted/70',
          )}
        />
        <button
          type="submit"
          disabled={mutation.isPending}
          aria-label={t('home.newsletterCta')}
          className={cn(
            'flex shrink-0 items-center gap-2 rounded-full bg-linear-to-r from-[#c79a2f] to-gold text-deep-brown transition-transform duration-300 hover:-translate-y-px disabled:opacity-60',
            compact ? 'h-9 w-9 justify-center' : 'h-10 px-5 text-[10px] font-semibold uppercase tracking-[0.16em]',
          )}
        >
          {compact ? (
            <FiArrowRight aria-hidden="true" className="rtl:rotate-180" />
          ) : (
            t('home.newsletterCta')
          )}
        </button>
      </div>
    </form>
  )
}

export default NewsletterForm
