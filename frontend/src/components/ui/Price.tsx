import { useFormatters } from '@/hooks/useUi'
import { cn } from '@/lib/utils'

interface PriceProps {
  amount: number
  compareAt?: number
  className?: string
  compareClassName?: string
  size?: 'sm' | 'md' | 'lg'
}

const sizes = {
  sm: 'text-sm',
  md: 'text-base',
  lg: 'font-display text-2xl',
}

export function Price({ amount, compareAt, className, compareClassName, size = 'md' }: PriceProps) {
  const { price } = useFormatters()

  return (
    <span className={cn('inline-flex items-baseline gap-2', className)}>
      <span className={cn('font-medium text-amber', sizes[size])}>{price(amount)}</span>
      {compareAt !== undefined && compareAt > amount && (
        <span className={cn('text-xs text-muted line-through', compareClassName)}>
          {price(compareAt)}
        </span>
      )}
    </span>
  )
}

export default Price
