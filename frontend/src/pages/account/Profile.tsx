import { useForm } from 'react-hook-form'
import { useTranslation } from 'react-i18next'
import { ApiClientError } from '@/api/errors'
import { updateProfile } from '@/api/profile'
import { USE_MOCKS } from '@/api/client'
import { Button } from '@/components/ui/Button'
import { Card, CardHeader } from '@/components/ui/Card'
import { Input } from '@/components/ui/Input'
import { Select } from '@/components/ui/Select'
import { SUPPORTED_LOCALES } from '@/i18n'
import { useAuthStore } from '@/store/auth'
import { useUiStore } from '@/store/ui'
import type { Locale } from '@/types'

interface ProfileForm {
  firstName: string
  lastName: string
  email: string
  phone: string
  language: Locale
}

export function Profile() {
  const { t } = useTranslation()
  const user = useAuthStore((state) => state.user)
  const setUser = useAuthStore((state) => state.setUser)
  const language = useUiStore((state) => state.language)
  const setLanguage = useUiStore((state) => state.setLanguage)
  const pushToast = useUiStore((state) => state.pushToast)

  const {
    register,
    handleSubmit,
    formState: { errors, isSubmitting },
  } = useForm<ProfileForm>({
    defaultValues: {
      firstName: user?.firstName ?? '',
      lastName: user?.lastName ?? '',
      email: user?.email ?? '',
      phone: user?.phone ?? '',
      language,
    },
  })

  const onSubmit = handleSubmit(async (values) => {
    setLanguage(values.language)

    if (USE_MOCKS) {
      pushToast({ tone: 'success', title: t('common.save') })
      return
    }

    try {
      const updated = await updateProfile({
        first_name: values.firstName,
        last_name: values.lastName,
        phone: values.phone || undefined,
        locale: values.language,
      })
      setUser(updated)
      pushToast({ tone: 'success', title: t('common.save') })
    } catch (error) {
      const message = error instanceof ApiClientError ? error.message : t('errors.serverTitle')
      pushToast({ tone: 'error', title: message })
    }
  })

  return (
    <div className="space-y-6">
      <header>
        <h1 className="font-display text-3xl">{t('account.profile')}</h1>
        <p className="mt-1.5 text-sm text-muted">{t('account.accountDetails')}</p>
      </header>

      <Card>
        <CardHeader title={t('account.accountDetails')} />
        <form onSubmit={onSubmit} noValidate className="grid gap-6 sm:grid-cols-2">
          <Input
            label={t('common.firstName')}
            error={errors.firstName && t('common.required')}
            {...register('firstName', { required: true })}
          />
          <Input
            label={t('common.lastName')}
            error={errors.lastName && t('common.required')}
            {...register('lastName', { required: true })}
          />
          <Input
            label={t('common.email')}
            type="email"
            error={errors.email && t('common.required')}
            {...register('email', { required: true, pattern: /.+@.+\..+/ })}
          />
          <Input label={t('common.phone')} {...register('phone')} />
          <Select
            label={t('common.language')}
            options={SUPPORTED_LOCALES.map((entry) => ({ value: entry.code, label: entry.label }))}
            {...register('language')}
          />

          <div className="sm:col-span-2">
            <Button type="submit" size="lg" loading={isSubmitting}>
              {t('common.save')}
            </Button>
          </div>
        </form>
      </Card>

      <Card>
        <CardHeader title={t('common.password')} />
        <div className="grid gap-6 sm:grid-cols-2">
          <Input label={t('common.password')} type="password" autoComplete="current-password" />
          <Input label={t('auth.confirmPassword')} type="password" autoComplete="new-password" />
          <div className="sm:col-span-2">
            <Button
              variant="outline"
              size="md"
              onClick={() => pushToast({ tone: 'info', title: t('auth.linkSent') })}
            >
              {t('auth.reset')}
            </Button>
          </div>
        </div>
      </Card>
    </div>
  )
}

export default Profile
