import type { HTMLAttributes, ReactNode } from 'react'
import { cn } from '@/lib/utils'

interface CardProps extends HTMLAttributes<HTMLDivElement> {
  children: ReactNode
  padded?: boolean
  hoverable?: boolean
}

export function Card({ children, padded = true, hoverable = false, className, ...rest }: CardProps) {
  return (
    <div
      className={cn(
        'rounded-lg border border-line bg-white shadow-soft',
        padded && 'p-6',
        hoverable &&
          'transition-all duration-500 ease-[cubic-bezier(.22,1,.36,1)] hover:-translate-y-1 hover:shadow-lift',
        className,
      )}
      {...rest}
    >
      {children}
    </div>
  )
}

interface CardHeaderProps {
  title: ReactNode
  action?: ReactNode
  icon?: ReactNode
  className?: string
}

export function CardHeader({ title, action, icon, className }: CardHeaderProps) {
  return (
    <div className={cn('mb-5 flex items-center justify-between gap-4', className)}>
      <h3 className="flex items-center gap-2 font-display text-lg text-amber">
        {icon}
        {title}
      </h3>
      {action}
    </div>
  )
}

export default Card
