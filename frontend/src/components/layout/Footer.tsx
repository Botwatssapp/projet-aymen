import type { ReactNode } from 'react'
import { Link } from 'react-router-dom'
import { useTranslation } from 'react-i18next'
import { FiGlobe, FiInstagram, FiMail, FiYoutube } from 'react-icons/fi'
import { Logo } from './Logo'
import { NewsletterForm } from '@/components/features/NewsletterForm'
import { footerNav } from '@/config/navigation'

export function Footer() {
  const { t } = useTranslation()
  const year = new Date().getFullYear()

  return (
    <footer className="mt-24 border-t border-sand-deep bg-sand/70">
      <div className="container-au grid gap-12 py-16 md:grid-cols-2 lg:grid-cols-5">
        <div className="lg:col-span-2">
          <Logo />
          <p className="mt-5 max-w-xs text-sm leading-relaxed text-muted">{t('footer.about')}</p>
          <div className="mt-6 flex items-center gap-3">
            <SocialLink href="https://instagram.com" label="Instagram">
              <FiInstagram size={15} />
            </SocialLink>
            <SocialLink href="https://youtube.com" label="YouTube">
              <FiYoutube size={15} />
            </SocialLink>
            <SocialLink href="mailto:bonjour@aurous.ma" label="Email">
              <FiMail size={15} />
            </SocialLink>
            <SocialLink href="https://aurous.ma" label="Site">
              <FiGlobe size={15} />
            </SocialLink>
          </div>
        </div>

        {footerNav.map((column) => (
          <nav key={column.titleKey} aria-label={t(column.titleKey)}>
            <h2 className="mb-4 text-[10px] font-semibold uppercase tracking-[0.2em] text-amber">
              {t(column.titleKey)}
            </h2>
            <ul className="space-y-2.5">
              {column.links.map((link) => (
                <li key={link.to}>
                  <Link
                    to={link.to}
                    className="link-underline text-sm text-muted transition-colors hover:text-dark-brown"
                  >
                    {t(link.labelKey)}
                  </Link>
                </li>
              ))}
            </ul>
          </nav>
        ))}

        <div>
          <h2 className="mb-4 text-[10px] font-semibold uppercase tracking-[0.2em] text-amber">
            {t('footer.newsletter')}
          </h2>
          <p className="mb-4 text-sm text-muted">{t('footer.newsletterBody')}</p>
          <NewsletterForm compact />
        </div>
      </div>

      <div className="border-t border-sand-deep">
        <div className="container-au flex flex-col items-center justify-between gap-3 py-6 text-[10px] uppercase tracking-[0.18em] text-muted sm:flex-row">
          <p>{t('footer.rights', { year })}</p>
          <p className="flex items-center gap-5">
            <span>{t('footer.madeIn')}</span>
            <span aria-hidden="true" className="text-gold">
              ✦
            </span>
            <span>{t('footer.globalShipping')}</span>
          </p>
        </div>
      </div>
    </footer>
  )
}

function SocialLink({
  href,
  label,
  children,
}: {
  href: string
  label: string
  children: ReactNode
}) {
  return (
    <a
      href={href}
      target="_blank"
      rel="noreferrer"
      aria-label={label}
      className="flex h-9 w-9 items-center justify-center rounded-full border border-line bg-white text-muted transition-all duration-300 hover:border-gold hover:text-gold-deep"
    >
      {children}
    </a>
  )
}

export default Footer
