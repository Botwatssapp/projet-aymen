import { useTranslation } from 'react-i18next'
import { FiStar } from 'react-icons/fi'
import { cn } from '@/lib/utils'

interface RatingProps {
  value: number
  count?: number
  size?: number
  className?: string
  showValue?: boolean
}

export function Rating({ value, count, size = 13, className, showValue = false }: RatingProps) {
  const { t } = useTranslation()
  const rounded = Math.round(value)

  return (
    <span className={cn('inline-flex items-center gap-1.5', className)}>
      <span
        className="inline-flex items-center gap-0.5"
        role="img"
        aria-label={`${value.toFixed(1)} / 5`}
      >
        {[1, 2, 3, 4, 5].map((star) => (
          <FiStar
            key={star}
            size={size}
            aria-hidden="true"
            className={star <= rounded ? 'fill-gold text-gold' : 'text-line'}
          />
        ))}
      </span>
      {showValue && <span className="text-xs text-muted">{value.toFixed(1)}</span>}
      {count !== undefined && (
        <span className="text-xs text-muted">
          ({count} {t('common.reviews')})
        </span>
      )}
    </span>
  )
}

export default Rating
