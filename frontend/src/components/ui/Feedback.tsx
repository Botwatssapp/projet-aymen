import type { ReactNode } from 'react'
import { useTranslation } from 'react-i18next'
import { FiAlertTriangle, FiInbox } from 'react-icons/fi'
import { Button } from './Button'
import { cn } from '@/lib/utils'

export function LoadingSpinner({ className, label }: { className?: string; label?: string }) {
  const { t } = useTranslation()
  return (
    <span role="status" className={cn('inline-flex items-center gap-2 text-muted', className)}>
      <span
        aria-hidden="true"
        className="h-4 w-4 animate-spin rounded-full border-[1.5px] border-gold border-t-transparent"
      />
      <span className="text-xs">{label ?? t('common.loading')}</span>
    </span>
  )
}

export function Skeleton({ className }: { className?: string }) {
  return (
    <div
      aria-hidden="true"
      className={cn('skeleton-shimmer rounded-md bg-sand/50', className)}
    />
  )
}

export function ProductCardSkeleton() {
  return (
    <div className="overflow-hidden rounded-lg border border-line bg-white">
      <Skeleton className="aspect-4/5 rounded-none" />
      <div className="space-y-2.5 p-5">
        <Skeleton className="h-2.5 w-20" />
        <Skeleton className="h-4 w-4/5" />
        <Skeleton className="h-3 w-3/5" />
        <Skeleton className="h-4 w-24" />
      </div>
    </div>
  )
}

interface StateProps {
  title: string
  description?: string
  action?: ReactNode
  icon?: ReactNode
  className?: string
}

export function EmptyState({ title, description, action, icon, className }: StateProps) {
  return (
    <div
      className={cn(
        'flex flex-col items-center justify-center rounded-lg border border-dashed border-line bg-white/60 px-6 py-16 text-center',
        className,
      )}
    >
      <span className="mb-4 flex h-14 w-14 items-center justify-center rounded-full bg-sand text-gold-deep">
        {icon ?? <FiInbox size={22} aria-hidden="true" />}
      </span>
      <h3 className="font-display text-xl">{title}</h3>
      {description && <p className="mt-2 max-w-sm text-sm text-muted">{description}</p>}
      {action && <div className="mt-6">{action}</div>}
    </div>
  )
}

interface ErrorStateProps {
  title?: string
  description?: string
  onRetry?: () => void
  className?: string
}

export function ErrorState({ title, description, onRetry, className }: ErrorStateProps) {
  const { t } = useTranslation()
  return (
    <div
      role="alert"
      className={cn(
        'flex flex-col items-center justify-center rounded-lg border border-danger/20 bg-danger/5 px-6 py-14 text-center',
        className,
      )}
    >
      <span className="mb-4 flex h-14 w-14 items-center justify-center rounded-full bg-danger/10 text-danger">
        <FiAlertTriangle size={22} aria-hidden="true" />
      </span>
      <h3 className="font-display text-xl">{title ?? t('errors.genericTitle')}</h3>
      <p className="mt-2 max-w-sm text-sm text-muted">{description ?? t('errors.genericBody')}</p>
      {onRetry && (
        <Button variant="outline" size="sm" className="mt-6" onClick={onRetry}>
          {t('errors.retry')}
        </Button>
      )}
    </div>
  )
}
