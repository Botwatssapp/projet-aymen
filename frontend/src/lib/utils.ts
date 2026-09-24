import clsx from 'clsx'
import type { ClassValue } from 'clsx'

export function cn(...inputs: ClassValue[]): string {
  return clsx(inputs)
}

/** Base prices are authored in MAD; these are indicative display rates. */
export const CURRENCY_RATES = {
  MAD: 1,
  EUR: 0.092,
  USD: 0.1,
} as const

export const CURRENCY_LOCALE = {
  MAD: 'fr-MA',
  EUR: 'fr-FR',
  USD: 'en-US',
} as const

export type SupportedCurrency = keyof typeof CURRENCY_RATES

export function convertPrice(amountInMad: number, currency: SupportedCurrency): number {
  return amountInMad * CURRENCY_RATES[currency]
}

export function formatPrice(
  amountInMad: number,
  currency: SupportedCurrency = 'MAD',
  locale?: string,
): string {
  const value = convertPrice(amountInMad, currency)
  return new Intl.NumberFormat(locale ?? CURRENCY_LOCALE[currency], {
    style: 'currency',
    currency,
    maximumFractionDigits: currency === 'MAD' ? 0 : 2,
    minimumFractionDigits: currency === 'MAD' ? 0 : 2,
  }).format(value)
}

export function formatDate(iso: string, locale = 'fr-FR'): string {
  const date = new Date(iso)
  if (Number.isNaN(date.getTime())) return iso
  return new Intl.DateTimeFormat(locale, {
    day: 'numeric',
    month: 'long',
    year: 'numeric',
  }).format(date)
}

export function formatShortDate(iso: string, locale = 'fr-FR'): string {
  const date = new Date(iso)
  if (Number.isNaN(date.getTime())) return iso
  return new Intl.DateTimeFormat(locale, {
    day: '2-digit',
    month: 'short',
    year: 'numeric',
  }).format(date)
}

/** Narrows an i18next language tag to the keys used by the static content maps. */
export function localeKey(language: string | undefined): 'fr' | 'en' | 'ar' {
  if (language?.startsWith('ar')) return 'ar'
  if (language?.startsWith('en')) return 'en'
  return 'fr'
}

export function slugify(value: string): string {
  return value
    .normalize('NFD')
    .replace(/[\u0300-\u036f]/g, '')
    .toLowerCase()
    .replace(/[^a-z0-9]+/g, '-')
    .replace(/^-+|-+$/g, '')
}

export function initialsOf(first: string, last = ''): string {
  return `${first.charAt(0)}${last.charAt(0)}`.toUpperCase() || 'A'
}

export function clamp(value: number, min: number, max: number): number {
  return Math.min(Math.max(value, min), max)
}

export function range(length: number, start = 0): number[] {
  return Array.from({ length }, (_, index) => index + start)
}

export function sleep(ms: number): Promise<void> {
  return new Promise((resolve) => {
    setTimeout(resolve, ms)
  })
}

export function orderReference(): string {
  const stamp = Date.now().toString().slice(-6)
  return `AUR-${stamp}`
}
