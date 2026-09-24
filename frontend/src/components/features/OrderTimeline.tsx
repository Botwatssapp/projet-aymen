import { FiCheck } from 'react-icons/fi'
import { cn } from '@/lib/utils'
import type { OrderEvent } from '@/types'

interface OrderTimelineProps {
  events: OrderEvent[]
  className?: string
}

export function OrderTimeline({ events, className }: OrderTimelineProps) {
  return (
    <ol className={cn('relative space-y-6 ps-8', className)}>
      <span
        aria-hidden="true"
        className="absolute inset-y-2 start-[11px] w-px bg-line"
      />
      {events.map((event) => (
        <li key={event.label} className="relative">
          <span
            aria-hidden="true"
            className={cn(
              'absolute -start-8 top-0.5 flex h-6 w-6 items-center justify-center rounded-full border',
              event.done ? 'border-gold bg-gold text-deep-brown' : 'border-line bg-white text-line',
            )}
          >
            {event.done ? <FiCheck size={12} /> : <span className="h-1.5 w-1.5 rounded-full bg-line" />}
          </span>
          <p className={cn('text-sm', event.done ? 'text-dark-brown' : 'text-muted')}>
            {event.label}
          </p>
          <p className="text-xs text-muted">{event.date}</p>
        </li>
      ))}
    </ol>
  )
}

export default OrderTimeline
