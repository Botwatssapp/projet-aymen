import type { ReactNode } from 'react'
import { cn } from '@/lib/utils'

export type BadgeTone = 'gold' | 'sand' | 'dark' | 'success' | 'danger' | 'info' | 'outline'

const tones: Record<BadgeTone, string> = {
  gold: 'bg-gold/15 text-gold-deep border-gold/30',
  sand: 'bg-sand text-dark-brown border-sand-deep',
  dark: 'bg-dark-brown text-cream border-dark-brown',
  success: 'bg-success/12 text-success border-success/25',
  danger: 'bg-danger/12 text-danger border-danger/25',
  info: 'bg-info/12 text-info border-info/25',
  outline: 'bg-transparent text-muted border-line',
}

interface BadgeProps {
  children: ReactNode
  tone?: BadgeTone
  className?: string
}

export function Badge({ children, tone = 'gold', className }: BadgeProps) {
  return (
    <span
      className={cn(
        'inline-flex items-center rounded-full border px-2.5 py-1 text-[9px] font-semibold uppercase tracking-[0.16em]',
        tones[tone],
        className,
      )}
    >
      {children}
    </span>
  )
}

export default Badge
