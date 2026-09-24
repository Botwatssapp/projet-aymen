import { Link } from 'react-router-dom'
import { cn } from '@/lib/utils'

interface LogoProps {
  className?: string
  tone?: 'dark' | 'light'
  withTagline?: boolean
  to?: string
}

export function Logo({ className, tone = 'dark', withTagline = false, to = '/' }: LogoProps) {
  return (
    <Link to={to} className={cn('inline-flex flex-col leading-none', className)}>
      <span
        className={cn(
          'font-display text-2xl tracking-[0.3em] md:text-[26px]',
          tone === 'dark' ? 'text-gold-deep' : 'text-gold',
        )}
      >
        AUROUS
      </span>
      {withTagline && (
        <span
          className={cn(
            'mt-1 text-[8px] uppercase tracking-[0.34em]',
            tone === 'dark' ? 'text-muted' : 'text-cream/50',
          )}
        >
          Moroccan Rituals
        </span>
      )}
    </Link>
  )
}

export default Logo
