import type { ButtonHTMLAttributes, ReactNode } from 'react'
import { cn } from '@/lib/utils'

export type ButtonVariant = 'primary' | 'outline' | 'ghost' | 'dark' | 'subtle' | 'link'
export type ButtonSize = 'sm' | 'md' | 'lg'

const base =
  'inline-flex items-center justify-center gap-2 rounded-full font-medium tracking-[0.12em] uppercase transition-all duration-300 ease-[cubic-bezier(.22,1,.36,1)] disabled:cursor-not-allowed disabled:opacity-50'

const variants: Record<ButtonVariant, string> = {
  primary:
    'bg-linear-to-r from-[#c79a2f] via-gold to-[#e0bb60] text-deep-brown shadow-[0_8px_24px_rgba(212,164,55,0.28)] hover:shadow-[0_12px_32px_rgba(212,164,55,0.42)] hover:-translate-y-px',
  outline:
    'border border-gold/60 text-dark-brown hover:bg-gold/10 hover:border-gold',
  ghost: 'text-dark-brown hover:bg-sand/60',
  dark: 'bg-dark-brown text-cream hover:bg-deep-brown',
  subtle: 'bg-sand text-dark-brown hover:bg-sand-deep',
  link: 'text-amber hover:text-gold px-0! rounded-none normal-case tracking-normal underline-offset-4 hover:underline',
}

const sizes: Record<ButtonSize, string> = {
  sm: 'h-9 px-4 text-[10px]',
  md: 'h-11 px-6 text-[11px]',
  lg: 'h-13 px-9 text-xs',
}

export interface ButtonProps extends ButtonHTMLAttributes<HTMLButtonElement> {
  variant?: ButtonVariant
  size?: ButtonSize
  loading?: boolean
  fullWidth?: boolean
  leadingIcon?: ReactNode
  trailingIcon?: ReactNode
}

export function buttonStyles(
  variant: ButtonVariant = 'primary',
  size: ButtonSize = 'md',
  fullWidth = false,
): string {
  return cn(base, variants[variant], sizes[size], fullWidth && 'w-full')
}

export function Button({
  variant = 'primary',
  size = 'md',
  loading = false,
  fullWidth = false,
  leadingIcon,
  trailingIcon,
  className,
  children,
  disabled,
  type = 'button',
  ...rest
}: ButtonProps) {
  return (
    <button
      type={type}
      className={cn(buttonStyles(variant, size, fullWidth), className)}
      disabled={disabled ?? loading}
      aria-busy={loading || undefined}
      {...rest}
    >
      {loading ? (
        <span
          aria-hidden="true"
          className="h-3.5 w-3.5 animate-spin rounded-full border-[1.5px] border-current border-t-transparent"
        />
      ) : (
        leadingIcon
      )}
      {children}
      {!loading && trailingIcon}
    </button>
  )
}

export default Button
