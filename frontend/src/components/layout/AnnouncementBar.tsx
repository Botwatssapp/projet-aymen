import { useTranslation } from 'react-i18next'
import { usePrefersReducedMotion } from '@/hooks/useUi'
import { cn } from '@/lib/utils'

const MESSAGES_KEYS = ['home.trustShipDesc', 'product.returnsNote', 'product.originNote'] as const

export function AnnouncementBar() {
  const { t } = useTranslation()
  const reduced = usePrefersReducedMotion()
  const messages = MESSAGES_KEYS.map((key) => t(key))

  return (
    <div className="overflow-hidden border-b border-dark-brown/10 bg-deep-brown text-cream">
      {reduced ? (
        <p className="py-2 text-center text-[10px] uppercase tracking-[0.24em]">{messages[0]}</p>
      ) : (
        <div className="flex w-max animate-marquee py-2" aria-hidden="true">
          {[0, 1].map((copy) => (
            <div key={copy} className="flex shrink-0">
              {messages.map((message, index) => (
                <span
                  key={`${copy}-${index}`}
                  className={cn(
                    'flex items-center gap-10 px-10 text-[10px] uppercase tracking-[0.24em] whitespace-nowrap',
                  )}
                >
                  <span className="text-gold">✦</span>
                  {message}
                </span>
              ))}
            </div>
          ))}
        </div>
      )}
      {!reduced && <p className="sr-only">{messages.join(' — ')}</p>}
    </div>
  )
}

export default AnnouncementBar
