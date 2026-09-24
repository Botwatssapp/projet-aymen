import { useState } from 'react'
import { Link, useSearchParams } from 'react-router-dom'
import { useForm } from 'react-hook-form'
import { useTranslation } from 'react-i18next'
import { resetPassword } from '@/api/auth'
import { Button } from '@/components/ui/Button'
import { Input } from '@/components/ui/Input'

interface ResetForm {
  password: string
  confirmPassword: string
}

export function ResetPassword() {
  const { t } = useTranslation()
  const [searchParams] = useSearchParams()
  const token = searchParams.get('token') ?? ''
  const [done, setDone] = useState(false)
  const [pending, setPending] = useState(false)

  const {
    register,
    handleSubmit,
    watch,
    formState: { errors },
  } = useForm<ResetForm>({ mode: 'onTouched' })

  const password = watch('password')

  const onSubmit = handleSubmit(async (values) => {
    setPending(true)
    try {
      await resetPassword(token, values.password)
      setDone(true)
    } finally {
      setPending(false)
    }
  })

  return (
    <div>
      <h1 className="font-display text-3xl">{t('auth.resetTitle')}</h1>
      <p className="mt-2 text-sm text-muted">{t('auth.resetSubtitle')}</p>

      {done ? (
        <div className="mt-8">
          <p role="status" className="rounded-md border border-success/25 bg-success/8 p-5 text-sm text-success">
            {t('auth.resetTitle')} ✓
          </p>
          <Link
            to="/connexion"
            className="mt-6 inline-block text-sm text-amber transition-colors hover:text-gold"
          >
            {t('auth.login')}
          </Link>
        </div>
      ) : (
        <form onSubmit={onSubmit} noValidate className="mt-8 space-y-6">
          <Input
            label={t('common.password')}
            type="password"
            autoComplete="new-password"
            error={errors.password && t('common.required')}
            {...register('password', { required: true, minLength: 6 })}
          />
          <Input
            label={t('auth.confirmPassword')}
            type="password"
            autoComplete="new-password"
            error={errors.confirmPassword && t('auth.passwordMismatch')}
            {...register('confirmPassword', {
              required: true,
              validate: (value) => value === password,
            })}
          />
          <Button type="submit" size="lg" fullWidth loading={pending}>
            {t('auth.reset')}
          </Button>
        </form>
      )}
    </div>
  )
}

export default ResetPassword
