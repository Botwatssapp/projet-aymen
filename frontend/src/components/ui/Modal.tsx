import { useEffect, useRef } from 'react'
import { createPortal } from 'react-dom'
import type { ReactNode } from 'react'
import { FiX } from 'react-icons/fi'
import { useEscapeKey, useLockBodyScroll } from '@/hooks/useUi'
import { cn } from '@/lib/utils'

interface ModalProps {
  open: boolean
  onClose: () => void
  title?: string
  description?: string
  children: ReactNode
  footer?: ReactNode
  size?: 'sm' | 'md' | 'lg'
}

const sizes = {
  sm: 'max-w-sm',
  md: 'max-w-lg',
  lg: 'max-w-2xl',
}

export function Modal({ open, onClose, title, description, children, footer, size = 'md' }: ModalProps) {
  const panelRef = useRef<HTMLDivElement>(null)

  useLockBodyScroll(open)
  useEscapeKey(open, onClose)

  useEffect(() => {
    if (open) panelRef.current?.focus()
  }, [open])

  if (!open || typeof document === 'undefined') return null

  return createPortal(
    <div className="fixed inset-0 z-[100] flex items-center justify-center p-4">
      <button
        type="button"
        aria-label="Fermer"
        className="absolute inset-0 cursor-default bg-deep-brown/45 backdrop-blur-[2px]"
        onClick={onClose}
      />
      <div
        ref={panelRef}
        role="dialog"
        aria-modal="true"
        aria-label={title}
        tabIndex={-1}
        className={cn(
          'animate-scale-in relative w-full rounded-lg border border-line bg-white p-7 shadow-lift outline-none',
          sizes[size],
        )}
      >
        <button
          type="button"
          onClick={onClose}
          className="absolute end-4 top-4 rounded-full p-2 text-muted transition-colors hover:bg-sand hover:text-dark-brown"
          aria-label="Fermer"
        >
          <FiX />
        </button>
        {title && <h2 className="pe-8 font-display text-2xl">{title}</h2>}
        {description && <p className="mt-2 text-sm text-muted">{description}</p>}
        <div className={cn(title && 'mt-5')}>{children}</div>
        {footer && <div className="mt-6 flex justify-end gap-3">{footer}</div>}
      </div>
    </div>,
    document.body,
  )
}

export default Modal
