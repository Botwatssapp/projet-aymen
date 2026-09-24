import { useState } from 'react'
import type { ReactNode } from 'react'
import { FiPlus } from 'react-icons/fi'
import { cn } from '@/lib/utils'

export interface AccordionItem {
  id: string
  title: string
  content: ReactNode
}

interface AccordionProps {
  items: AccordionItem[]
  className?: string
  /** Allow several panels open at once. */
  multiple?: boolean
  defaultOpen?: string[]
}

export function Accordion({ items, className, multiple = false, defaultOpen = [] }: AccordionProps) {
  const [open, setOpen] = useState<string[]>(defaultOpen)

  const toggle = (id: string) => {
    setOpen((current) => {
      if (current.includes(id)) return current.filter((entry) => entry !== id)
      return multiple ? [...current, id] : [id]
    })
  }

  return (
    <div className={cn('divide-y divide-line border-y border-line', className)}>
      {items.map((item) => {
        const expanded = open.includes(item.id)
        return (
          <div key={item.id}>
            <h3>
              <button
                type="button"
                onClick={() => toggle(item.id)}
                aria-expanded={expanded}
                aria-controls={`accordion-${item.id}`}
                className="flex w-full items-center justify-between gap-6 py-5 text-start"
              >
                <span
                  className={cn(
                    'font-display text-base transition-colors duration-300',
                    expanded ? 'text-amber' : 'text-dark-brown',
                  )}
                >
                  {item.title}
                </span>
                <FiPlus
                  aria-hidden="true"
                  className={cn(
                    'shrink-0 text-gold transition-transform duration-400 ease-[cubic-bezier(.22,1,.36,1)]',
                    expanded && 'rotate-45',
                  )}
                />
              </button>
            </h3>
            <div
              id={`accordion-${item.id}`}
              hidden={!expanded}
              className="pb-5 pe-10 text-sm leading-relaxed text-muted"
            >
              {item.content}
            </div>
          </div>
        )
      })}
    </div>
  )
}

export default Accordion
