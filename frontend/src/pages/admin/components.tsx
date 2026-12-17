import type { ReactNode } from 'react'
import { useTranslation } from 'react-i18next'
import { cn } from '@/lib/utils'
import type { OrderStatus } from '@/types'

export function AdminPanel({
  title,
  action,
  children,
  className,
}: {
  title?: string
  action?: ReactNode
  children: ReactNode
  className?: string
}) {
  return (
    <section className={cn('rounded-xl border border-white/6 bg-[#211814] p-6', className)}>
      {(title || action) && (
        <header className="mb-6 flex items-center justify-between gap-4">
          {title && <h2 className="font-display text-lg text-[#e7dccb]">{title}</h2>}
          {action}
        </header>
      )}
      {children}
    </section>
  )
}

export function AdminHeading({
  title,
  subtitle,
  action,
}: {
  title: string
  subtitle?: string
  action?: ReactNode
}) {
  return (
    <header className="mb-7 flex flex-wrap items-end justify-between gap-4">
      <div>
        <h1 className="font-display text-2xl text-[#e7dccb]">{title}</h1>
        {subtitle && <p className="mt-1 text-sm text-[#e7dccb]/45">{subtitle}</p>}
      </div>
      {action}
    </header>
  )
}

const STATUS_STYLES: Record<OrderStatus, string> = {
  pending: 'bg-white/8 text-[#e7dccb]/70',
  payment_pending: 'bg-[#c97b2a]/12 text-[#e2a05c]',
  paid: 'bg-[#4f7a52]/20 text-[#8dc194]',
  processing: 'bg-[#c97b2a]/18 text-[#e2a05c]',
  shipped: 'bg-[#4f7a52]/20 text-[#8dc194]',
  delivered: 'bg-[#d4a437]/18 text-gold',
  cancelled: 'bg-[#b0452f]/18 text-[#e08b76]',
  refunded: 'bg-white/8 text-[#e7dccb]/60',
  payment_failed: 'bg-[#b0452f]/18 text-[#e08b76]',
}

export function AdminStatus({ status }: { status: OrderStatus }) {
  const { t } = useTranslation()
  return (
    <span
      className={cn(
        'inline-flex rounded-full px-2.5 py-1 text-[9px] font-semibold uppercase tracking-[0.14em]',
        STATUS_STYLES[status],
      )}
    >
      {t(`order.status.${status}`)}
    </span>
  )
}

export function AdminTable({
  headers,
  children,
}: {
  headers: string[]
  children: ReactNode
}) {
  return (
    <div className="overflow-x-auto">
      <table className="w-full min-w-150 text-sm">
        <thead>
          <tr className="border-b border-white/8 text-[9px] uppercase tracking-[0.16em] text-[#e7dccb]/40">
            {headers.map((header, index) => (
              <th
                key={header}
                scope="col"
                className={cn(
                  'pb-3 font-medium',
                  index === headers.length - 1 ? 'text-end' : 'text-start',
                )}
              >
                {header}
              </th>
            ))}
          </tr>
        </thead>
        <tbody className="divide-y divide-white/5">{children}</tbody>
      </table>
    </div>
  )
}
