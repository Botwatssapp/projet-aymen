import i18n from 'i18next'
import { initReactI18next } from 'react-i18next'
import type { Locale } from '@/types'
import ar from './locales/ar.json'
import en from './locales/en.json'
import fr from './locales/fr.json'

export const SUPPORTED_LOCALES: { code: Locale; label: string; short: string; dir: 'ltr' | 'rtl' }[] =
  [
    { code: 'fr', label: 'Français', short: 'FR', dir: 'ltr' },
    { code: 'en', label: 'English', short: 'EN', dir: 'ltr' },
    { code: 'ar', label: 'العربية', short: 'AR', dir: 'rtl' },
  ]

export const DEFAULT_LOCALE: Locale = 'fr'

export function directionOf(locale: Locale): 'ltr' | 'rtl' {
  return locale === 'ar' ? 'rtl' : 'ltr'
}

export function intlLocaleOf(locale: Locale): string {
  if (locale === 'ar') return 'ar-MA'
  if (locale === 'en') return 'en-GB'
  return 'fr-FR'
}

/** Keeps <html lang/dir> in sync so RTL layout and Arabic typography apply globally. */
export function applyDocumentLocale(locale: Locale): void {
  if (typeof document === 'undefined') return
  document.documentElement.lang = locale
  document.documentElement.dir = directionOf(locale)
}

void i18n.use(initReactI18next).init({
  resources: {
    fr: { translation: fr },
    en: { translation: en },
    ar: { translation: ar },
  },
  lng: DEFAULT_LOCALE,
  fallbackLng: DEFAULT_LOCALE,
  supportedLngs: SUPPORTED_LOCALES.map((entry) => entry.code),
  interpolation: { escapeValue: false },
  returnNull: false,
})

export default i18n
