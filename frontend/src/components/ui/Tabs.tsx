import { useId, useState } from 'react'
import type { ReactNode } from 'react'
import { cn } from '@/lib/utils'

export interface TabItem {
  id: string
  label: string
  content: ReactNode
}

interface TabsProps {
  items: TabItem[]
  className?: string
  defaultTab?: string
}

export function Tabs({ items, className, defaultTab }: TabsProps) {
  const uid = useId()
  const [active, setActive] = useState(defaultTab ?? items[0]?.id)

  if (!items.length) return null

  return (
    <div className={className}>
      <div role="tablist" className="flex gap-6 border-b border-line">
        {items.map((item) => {
          const selected = item.id === active
          return (
            <button
              key={item.id}
              type="button"
              role="tab"
              id={`${uid}-tab-${item.id}`}
              aria-selected={selected}
              aria-controls={`${uid}-panel-${item.id}`}
              onClick={() => setActive(item.id)}
              className={cn(
                '-mb-px border-b-2 pb-3 text-xs font-medium uppercase tracking-[0.16em] transition-colors duration-300',
                selected
                  ? 'border-gold text-dark-brown'
                  : 'border-transparent text-muted hover:text-dark-brown',
              )}
            >
              {item.label}
            </button>
          )
        })}
      </div>

      {items.map((item) => (
        <div
          key={item.id}
          role="tabpanel"
          id={`${uid}-panel-${item.id}`}
          aria-labelledby={`${uid}-tab-${item.id}`}
          hidden={item.id !== active}
          className="pt-5 text-sm leading-relaxed text-muted"
        >
          {item.id === active && item.content}
        </div>
      ))}
    </div>
  )
}

export default Tabs
