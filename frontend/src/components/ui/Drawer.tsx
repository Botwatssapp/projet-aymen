import { createPortal } from 'react-dom'
import type { ReactNode } from 'react'
import { FiX } from 'react-icons/fi'
import { useEscapeKey, useLockBodyScroll } from '@/hooks/useUi'
import { cn } from '@/lib/utils'

interface DrawerProps {
  open: boolean
  onClose: () => void
  title?: string
  side?: 'right' | 'left'
  children: ReactNode
  footer?: ReactNode
  widthClass?: string
}

export function Drawer({
  open,
  onClose,
  title,
  side = 'right',
  children,
  footer,
  widthClass = 'w-full max-w-md',
}: DrawerProps) {
  useLockBodyScroll(open)
  useEscapeKey(open, onClose)

  if (!open || typeof document === 'undefined') return null

  return createPortal(
    <div className="fixed inset-0 z-[100]">
      <button
        type="button"
        aria-label="Fermer"
        className="animate-fade absolute inset-0 cursor-default bg-deep-brown/40 backdrop-blur-[2px]"
        onClick={onClose}
      />
      <aside
        role="dialog"
        aria-modal="true"
        aria-label={title}
        className={cn(
          'absolute inset-y-0 flex flex-col bg-cream shadow-lift',
          widthClass,
          side === 'right' ? 'end-0 animate-drawer-right' : 'start-0 animate-drawer-left',
        )}
      >
        <header className="flex items-center justify-between border-b border-line px-6 py-5">
          <h2 className="font-display text-xl">{title}</h2>
          <button
            type="button"
            onClick={onClose}
            aria-label="Fermer"
            className="rounded-full p-2 text-muted transition-colors hover:bg-sand hover:text-dark-brown"
          >
            <FiX />
          </button>
        </header>
        <div className="flex-1 overflow-y-auto px-6 py-5">{children}</div>
        {footer && <footer className="border-t border-line px-6 py-5">{footer}</footer>}
      </aside>
    </div>,
    document.body,
  )
}

export default Drawer
