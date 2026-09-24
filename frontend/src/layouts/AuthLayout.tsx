import { Link, Outlet } from 'react-router-dom'
import { useTranslation } from 'react-i18next'
import { FiArrowLeft } from 'react-icons/fi'
import { Logo } from '@/components/layout/Logo'

export function AuthLayout() {
  const { t } = useTranslation()

  return (
    <div className="grid min-h-screen lg:grid-cols-[1fr_1.1fr]">
      <section className="flex flex-col justify-center bg-cream px-6 py-12 sm:px-12 lg:px-16">
        <div className="mx-auto w-full max-w-sm">
          <Logo withTagline />
          <div className="mt-10">
            <Outlet />
          </div>
          <Link
            to="/"
            className="mt-10 inline-flex items-center gap-2 text-xs uppercase tracking-[0.16em] text-muted transition-colors hover:text-amber"
          >
            <FiArrowLeft aria-hidden="true" className="rtl:rotate-180" />
            {t('errors.notFoundCta')}
          </Link>
        </div>
      </section>

      <aside className="relative hidden overflow-hidden bg-deep-brown lg:block" aria-hidden="true">
        <div className="pattern-zellige absolute inset-0 opacity-40" />
        <div className="absolute inset-0 bg-[radial-gradient(ellipse_at_30%_20%,rgba(212,164,55,0.28),transparent_60%)]" />
        <div className="relative flex h-full flex-col justify-end p-14">
          <p className="eyebrow text-gold">{t('brand.tagline')}</p>
          <p className="mt-4 max-w-md font-display text-4xl leading-tight text-cream">
            {t('brand.signature')}
          </p>
          <p className="mt-5 max-w-sm text-sm text-cream/60">{t('home.heroSubtitle')}</p>
        </div>
      </aside>
    </div>
  )
}

export default AuthLayout
