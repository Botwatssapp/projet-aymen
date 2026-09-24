import type { ReactNode } from 'react'
import { cn } from '@/lib/utils'

interface SectionHeadingProps {
  eyebrow?: string
  title: ReactNode
  subtitle?: ReactNode
  align?: 'start' | 'center'
  action?: ReactNode
  className?: string
  titleClassName?: string
}

export function SectionHeading({
  eyebrow,
  title,
  subtitle,
  align = 'start',
  action,
  className,
  titleClassName,
}: SectionHeadingProps) {
  return (
    <div
      className={cn(
        'flex gap-5',
        align === 'center'
          ? 'flex-col items-center text-center'
          : 'flex-col items-start sm:flex-row sm:items-end sm:justify-between',
        className,
      )}
    >
      <div className={cn(align === 'center' && 'max-w-2xl')}>
        {eyebrow && <p className="eyebrow mb-3">{eyebrow}</p>}
        <h2 className={cn('font-display text-3xl md:text-4xl', titleClassName)}>{title}</h2>
        {subtitle && (
          <p className={cn('mt-3 text-sm text-muted', align === 'center' && 'mx-auto max-w-xl')}>
            {subtitle}
          </p>
        )}
        {align === 'center' && <div className="rule-gold mx-auto mt-6 w-24" />}
      </div>
      {action && <div className="shrink-0">{action}</div>}
    </div>
  )
}

export default SectionHeading
