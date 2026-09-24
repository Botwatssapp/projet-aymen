import { Link, useNavigate } from 'react-router-dom'
import { useForm } from 'react-hook-form'
import { useTranslation } from 'react-i18next'
import { Button } from '@/components/ui/Button'
import { Input } from '@/components/ui/Input'
import { useAuthStore } from '@/store/auth'
import { useUiStore } from '@/store/ui'

interface RegisterForm {
  firstName: string
  lastName: string
  email: string
  password: string
  confirmPassword: string
  terms: boolean
}

export function Register() {
  const { t } = useTranslation()
  const navigate = useNavigate()
  const registerUser = useAuthStore((state) => state.register)
  const status = useAuthStore((state) => state.status)
  const pushToast = useUiStore((state) => state.pushToast)

  const {
    register,
    handleSubmit,
    watch,
    formState: { errors },
  } = useForm<RegisterForm>({ mode: 'onTouched' })

  const password = watch('password')

  const onSubmit = handleSubmit(async (values) => {
    const ok = await registerUser({
      firstName: values.firstName,
      lastName: values.lastName,
      email: values.email,
      password: values.password,
    })
    if (ok) {
      pushToast({ tone: 'success', title: t('auth.registerTitle') })
      navigate('/compte')
    }
  })

  return (
    <div>
      <h1 className="font-display text-3xl">{t('auth.registerTitle')}</h1>
      <p className="mt-2 text-sm text-muted">{t('auth.registerSubtitle')}</p>

      <form onSubmit={onSubmit} noValidate className="mt-8 space-y-6">
        <div className="grid gap-6 sm:grid-cols-2">
          <Input
            label={t('common.firstName')}
            autoComplete="given-name"
            error={errors.firstName && t('common.required')}
            {...register('firstName', { required: true })}
          />
          <Input
            label={t('common.lastName')}
            autoComplete="family-name"
            error={errors.lastName && t('common.required')}
            {...register('lastName', { required: true })}
          />
        </div>

        <Input
          label={t('common.email')}
          type="email"
          autoComplete="email"
          error={errors.email && t('common.required')}
          {...register('email', { required: true, pattern: /.+@.+\..+/ })}
        />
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

        <label className="flex items-start gap-2.5 text-xs text-muted">
          <input
            type="checkbox"
            className="mt-0.5 accent-[#D4A437]"
            {...register('terms', { required: true })}
          />
          {t('auth.acceptTerms')}
        </label>
        {errors.terms && (
          <p role="alert" className="text-xs text-danger">
            {t('common.required')}
          </p>
        )}

        <Button type="submit" size="lg" fullWidth loading={status === 'loading'}>
          {t('auth.register')}
        </Button>
      </form>

      <p className="mt-8 text-sm text-muted">
        {t('auth.hasAccount')}{' '}
        <Link to="/connexion" className="text-amber transition-colors hover:text-gold">
          {t('auth.login')}
        </Link>
      </p>
    </div>
  )
}

export default Register
