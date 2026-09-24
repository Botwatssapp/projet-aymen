import { useTranslation } from 'react-i18next'
import { FiMinus, FiPlus } from 'react-icons/fi'
import { cn } from '@/lib/utils'

interface QuantitySelectorProps {
  value: number
  onChange: (value: number) => void
  min?: number
  max?: number
  size?: 'sm' | 'md'
  className?: string
}

export function QuantitySelector({
  value,
  onChange,
  min = 1,
  max = 99,
  size = 'md',
  className,
}: QuantitySelectorProps) {
  const { t } = useTranslation()
  const dimension = size === 'sm' ? 'h-8' : 'h-11'
  const buttonSize = size === 'sm' ? 'w-8' : 'w-10'

  return (
    <div
      className={cn(
        'inline-flex items-center rounded-full border border-line bg-white',
        dimension,
        className,
      )}
    >
      <button
        type="button"
        aria-label={`${t('common.quantity')} -`}
        onClick={() => onChange(Math.max(value - 1, min))}
        disabled={value <= min}
        className={cn(
          'flex h-full items-center justify-center rounded-s-full text-muted transition-colors hover:text-dark-brown disabled:opacity-35',
          buttonSize,
        )}
      >
        <FiMinus size={13} />
      </button>
      <span
        aria-live="polite"
        className={cn(
          'min-w-7 text-center text-sm font-medium tabular-nums text-dark-brown',
          size === 'sm' && 'text-xs',
        )}
      >
        {value}
      </span>
      <button
        type="button"
        aria-label={`${t('common.quantity')} +`}
        onClick={() => onChange(Math.min(value + 1, max))}
        disabled={value >= max}
        className={cn(
          'flex h-full items-center justify-center rounded-e-full text-muted transition-colors hover:text-dark-brown disabled:opacity-35',
          buttonSize,
        )}
      >
        <FiPlus size={13} />
      </button>
    </div>
  )
}

export default QuantitySelector
