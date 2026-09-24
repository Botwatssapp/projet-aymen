import { useId } from 'react'
import type { SelectHTMLAttributes } from 'react'
import { FiChevronDown } from 'react-icons/fi'
import { cn } from '@/lib/utils'

export interface SelectOption {
  value: string
  label: string
}

export interface SelectProps extends Omit<SelectHTMLAttributes<HTMLSelectElement>, 'children'> {
  label?: string
  options: SelectOption[]
  error?: string
  variant?: 'underline' | 'boxed'
}

export function Select({
  label,
  options,
  error,
  variant = 'underline',
  className,
  id,
  ...rest
}: SelectProps) {
  const generatedId = useId()
  const selectId = id ?? generatedId

  return (
    <div className="w-full">
      {label && (
        <label
          htmlFor={selectId}
          className="mb-1.5 block text-[10px] font-medium uppercase tracking-[0.18em] text-muted"
        >
          {label}
        </label>
      )}
      <div className="relative">
        <select
          id={selectId}
          aria-invalid={error ? true : undefined}
          className={cn(
            'w-full appearance-none bg-transparent pe-8 text-sm text-ink outline-none transition-colors duration-300 focus:border-gold',
            variant === 'underline'
              ? 'border-b border-line pb-2 pt-1'
              : 'rounded-md border border-line bg-white px-4 py-2.5',
            error && 'border-danger',
            className,
          )}
          {...rest}
        >
          {options.map((option) => (
            <option key={option.value} value={option.value}>
              {option.label}
            </option>
          ))}
        </select>
        <FiChevronDown
          aria-hidden="true"
          className="pointer-events-none absolute end-2 top-1/2 -translate-y-1/2 text-muted"
        />
      </div>
      {error && <p className="mt-1.5 text-xs text-danger">{error}</p>}
    </div>
  )
}

export default Select
