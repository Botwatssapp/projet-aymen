import { createPortal } from 'react-dom'
import { FiAlertCircle, FiCheck, FiInfo, FiX } from 'react-icons/fi'
import { useUiStore } from '@/store/ui'
import type { ToastTone } from '@/store/ui'
import { cn } from '@/lib/utils'

const toneStyles: Record<ToastTone, string> = {
  success: 'border-s-success',
  error: 'border-s-danger',
  info: 'border-s-gold',
}

const toneIcons: Record<ToastTone, typeof FiCheck> = {
  success: FiCheck,
  error: FiAlertCircle,
  info: FiInfo,
}

export function ToastViewport() {
  const toasts = useUiStore((state) => state.toasts)
  const dismiss = useUiStore((state) => state.dismissToast)

  if (typeof document === 'undefined') return null

  return createPortal(
    <div
      aria-live="polite"
      aria-atomic="false"
      className="pointer-events-none fixed bottom-5 end-5 z-[200] flex w-[min(22rem,calc(100vw-2.5rem))] flex-col gap-2.5"
    >
      {toasts.map((toast) => {
        const Icon = toneIcons[toast.tone]
        return (
          <div
            key={toast.id}
            role="status"
            className={cn(
              'animate-fade-up pointer-events-auto flex items-start gap-3 rounded-md border border-line border-s-2 bg-white px-4 py-3 shadow-lift',
              toneStyles[toast.tone],
            )}
          >
            <Icon aria-hidden="true" className="mt-0.5 shrink-0 text-gold" />
            <div className="flex-1">
              <p className="text-sm font-medium text-dark-brown">{toast.title}</p>
              {toast.description && (
                <p className="mt-0.5 text-xs text-muted">{toast.description}</p>
              )}
            </div>
            <button
              type="button"
              onClick={() => dismiss(toast.id)}
              aria-label="Fermer la notification"
              className="rounded-full p-1 text-muted transition-colors hover:text-dark-brown"
            >
              <FiX size={14} />
            </button>
          </div>
        )
      })}
    </div>,
    document.body,
  )
}

export default ToastViewport
