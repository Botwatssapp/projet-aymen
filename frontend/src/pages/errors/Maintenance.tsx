import { useTranslation } from 'react-i18next'
import { Logo } from '@/components/layout/Logo'
import { NewsletterForm } from '@/components/features/NewsletterForm'

export function Maintenance() {
  const { t } = useTranslation()

  return (
    <div className="relative flex min-h-screen flex-col items-center justify-center overflow-hidden bg-deep-brown px-6 text-center">
      <div className="pattern-zellige absolute inset-0 opacity-30" aria-hidden="true" />
      <div
        className="absolute inset-0 bg-[radial-gradient(ellipse_at_50%_25%,rgba(212,164,55,0.22),transparent_60%)]"
        aria-hidden="true"
      />

      <div className="relative max-w-lg">
        <Logo tone="light" withTagline className="items-center" />
        <h1 className="mt-10 font-display text-4xl text-cream md:text-5xl">
          {t('errors.maintenanceTitle')}
        </h1>
        <p className="mt-5 text-sm text-cream/65">{t('errors.maintenanceBody')}</p>

        <div className="mt-10">
          <p className="eyebrow text-gold">{t('home.newsletterEyebrow')}</p>
          <NewsletterForm className="mt-4" tone="dark" />
        </div>

        <p className="mt-12 text-[10px] uppercase tracking-[0.2em] text-cream/35">
          bonjour@aurous.ma · Marrakech
        </p>
      </div>
    </div>
  )
}

export default Maintenance
