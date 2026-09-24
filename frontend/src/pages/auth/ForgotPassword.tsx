import { useState } from 'react'
import { Link } from 'react-router-dom'
import { useForm } from 'react-hook-form'
import { useTranslation } from 'react-i18next'
import { requestPasswordReset } from '@/api/auth'
import { Button } from '@/components/ui/Button'
import { Input } from '@/components/ui/Input'

interface ForgotForm {
  email: string
}

export function ForgotPassword() {
  const { t } = useTranslation()
  const [sent, setSent] = useState(false)
  const [pending, setPending] = useState(false)

  const {
    register,
    handleSubmit,
    formState: { errors },
  } = useForm<ForgotForm>({ mode: 'onTouched' })

  const onSubmit = handleSubmit(async (values) => {
    setPending(true)
    try {
      await requestPasswordReset(values.email)
      setSent(true)
    } finally {
      setPending(false)
    }
  })

  return (
    <div>
      <h1 className="font-display text-3xl">{t('auth.forgotTitle')}</h1>
      <p className="mt-2 text-sm text-muted">{t('auth.forgotSubtitle')}</p>

      {sent ? (
        <p role="status" className="mt-8 rounded-md border border-success/25 bg-success/8 p-5 text-sm text-success">
          {t('auth.linkSent')}
        </p>
      ) : (
        <form onSubmit={onSubmit} noValidate className="mt-8 space-y-6">
          <Input
            label={t('common.email')}
            type="email"
            autoComplete="email"
            error={errors.email && t('common.required')}
            {...register('email', { required: true, pattern: /.+@.+\..+/ })}
          />
          <Button type="submit" size="lg" fullWidth loading={pending}>
            {t('auth.sendLink')}
          </Button>
        </form>
      )}

      <p className="mt-8 text-sm text-muted">
        <Link to="/connexion" className="text-amber transition-colors hover:text-gold">
          {t('auth.login')}
        </Link>
      </p>
    </div>
  )
}

export default ForgotPassword
