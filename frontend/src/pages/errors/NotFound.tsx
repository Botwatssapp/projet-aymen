import { Link } from 'react-router-dom'
import { useTranslation } from 'react-i18next'
import { buttonStyles } from '@/components/ui/Button'

export function NotFound() {
  const { t } = useTranslation()

  return (
    <div className="container-au flex min-h-[70vh] flex-col items-center justify-center py-20 text-center">
      <p className="font-display text-[clamp(5rem,18vw,11rem)] leading-none text-gradient-gold">
        404
      </p>
      <div className="rule-gold mt-2 w-32" />
      <h1 className="mt-7 font-display text-3xl md:text-4xl">{t('errors.notFoundTitle')}</h1>
      <p className="mt-4 max-w-md text-sm text-muted">{t('errors.notFoundBody')}</p>

      <div className="mt-9 flex flex-wrap justify-center gap-4">
        <Link to="/" className={buttonStyles('primary', 'lg')}>
          {t('errors.notFoundCta')}
        </Link>
        <Link to="/boutique" className={buttonStyles('outline', 'lg')}>
          {t('shop.title')}
        </Link>
      </div>
    </div>
  )
}

export default NotFound
