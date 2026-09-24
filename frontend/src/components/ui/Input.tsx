import { useId } from 'react'
import type { InputHTMLAttributes, ReactNode, TextareaHTMLAttributes } from 'react'
import { cn } from '@/lib/utils'

const fieldBase =
  'w-full bg-transparent border-b border-line pb-2 pt-1 text-sm text-ink placeholder:text-muted/60 outline-none transition-colors duration-300 focus:border-gold disabled:opacity-50'

export interface InputProps extends InputHTMLAttributes<HTMLInputElement> {
  label?: string
  error?: string
  hint?: string
  icon?: ReactNode
  /** Boxed fields read better inside cards; underlined ones match the editorial forms. */
  variant?: 'underline' | 'boxed'
}

export function Input({
  label,
  error,
  hint,
  icon,
  variant = 'underline',
  className,
  id,
  ...rest
}: InputProps) {
  const generatedId = useId()
  const inputId = id ?? generatedId
  const describedBy = error ? `${inputId}-error` : hint ? `${inputId}-hint` : undefined

  return (
    <div className="w-full">
      {label && (
        <label
          htmlFor={inputId}
          className="mb-1.5 block text-[10px] font-medium uppercase tracking-[0.18em] text-muted"
        >
          {label}
        </label>
      )}
      <div className="relative flex items-center">
        {icon && <span className="pointer-events-none absolute start-0 text-muted">{icon}</span>}
        <input
          id={inputId}
          aria-invalid={error ? true : undefined}
          aria-describedby={describedBy}
          className={cn(
            variant === 'underline'
              ? fieldBase
              : 'w-full rounded-md border border-line bg-white px-4 py-2.5 text-sm text-ink outline-none transition-colors duration-300 placeholder:text-muted/60 focus:border-gold disabled:opacity-50',
            icon && 'ps-7',
            error && 'border-danger focus:border-danger',
            className,
          )}
          {...rest}
        />
      </div>
      {error ? (
        <p id={`${inputId}-error`} className="mt-1.5 text-xs text-danger">
          {error}
        </p>
      ) : hint ? (
        <p id={`${inputId}-hint`} className="mt-1.5 text-xs text-muted">
          {hint}
        </p>
      ) : null}
    </div>
  )
}

export interface TextareaProps extends TextareaHTMLAttributes<HTMLTextAreaElement> {
  label?: string
  error?: string
}

export function Textarea({ label, error, className, id, ...rest }: TextareaProps) {
  const generatedId = useId()
  const fieldId = id ?? generatedId

  return (
    <div className="w-full">
      {label && (
        <label
          htmlFor={fieldId}
          className="mb-1.5 block text-[10px] font-medium uppercase tracking-[0.18em] text-muted"
        >
          {label}
        </label>
      )}
      <textarea
        id={fieldId}
        rows={5}
        aria-invalid={error ? true : undefined}
        className={cn(
          'w-full rounded-md border border-line bg-white/60 px-4 py-3 text-sm text-ink outline-none transition-colors duration-300 placeholder:text-muted/60 focus:border-gold',
          error && 'border-danger',
          className,
        )}
        {...rest}
      />
      {error && <p className="mt-1.5 text-xs text-danger">{error}</p>}
    </div>
  )
}

export default Input
