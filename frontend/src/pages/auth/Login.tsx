import { useEffect, useRef } from 'react'
import { Link, useLocation, useNavigate, useSearchParams } from 'react-router-dom'
import { useForm } from 'react-hook-form'
import { useTranslation } from 'react-i18next'
import { Button } from '@/components/ui/Button'
import { Input } from '@/components/ui/Input'
import { useAuthStore } from '@/store/auth'
import { useUiStore } from '@/store/ui'
import {
  captureInitialPostLoginPath,
  extractLoginRedirectStateFrom,
  type PostLoginDestinationContext,
} from '@/lib/authRedirect'
import {
  resolveAuthenticatedPostLoginRoute,
  resolveIntendedDeepLink,
  resolveStaffBackofficeAccess,
} from '@/lib/postLoginRouting'

interface LoginForm {
  email: string
  password: string
  remember: boolean
}

export function Login() {
  const { t } = useTranslation()
  const navigate = useNavigate()
  const location = useLocation()
  const [searchParams] = useSearchParams()
  const login = useAuthStore((state) => state.login)
  const status = useAuthStore((state) => state.status)
  const error = useAuthStore((state) => state.error)
  const pushToast = useUiStore((state) => state.pushToast)

  const preservedDestination = useRef<string | null>(null)

  useEffect(() => {
    if (preservedDestination.current !== null) {
      return
    }
    const captured = captureInitialPostLoginPath(
      searchParams.get('redirect'),
      extractLoginRedirectStateFrom(location.state),
    )
    if (captured) {
      preservedDestination.current = captured
    }
  }, [searchParams, location.state])

  const {
    register,
    handleSubmit,
    formState: { errors },
  } = useForm<LoginForm>({ mode: 'onTouched' })

  const onSubmit = handleSubmit(async (values) => {
    const ok = await login(values.email, values.password)
    if (ok) {
      pushToast({ tone: 'success', title: t('auth.loginTitle') })
      const contextual: PostLoginDestinationContext = {
        redirectParam: searchParams.get('redirect'),
        stateFrom: location.state,
        windowSearch: window.location.search,
        historyState: window.history.state,
      }
      const user = useAuthStore.getState().user
      const canAccessBackoffice = await resolveStaffBackofficeAccess(user)
      const deepLink = resolveIntendedDeepLink(preservedDestination.current, contextual)
      navigate(resolveAuthenticatedPostLoginRoute(canAccessBackoffice, deepLink))
    }
  })

  return (
    <div>
      <h1 className="font-display text-3xl">{t('auth.loginTitle')}</h1>
      <p className="mt-2 text-sm text-muted">{t('auth.loginSubtitle')}</p>

      <form onSubmit={onSubmit} noValidate className="mt-8 space-y-6">
        <Input
          label={t('common.email')}
          type="email"
          autoComplete="email"
          placeholder="vous@exemple.com"
          error={errors.email && t('common.required')}
          {...register('email', { required: true, pattern: /.+@.+\..+/ })}
        />
        <Input
          label={t('common.password')}
          type="password"
          autoComplete="current-password"
          placeholder="••••••••"
          error={errors.password && t('common.required')}
          {...register('password', { required: true, minLength: 6 })}
        />

        <div className="flex items-center justify-between">
          <label className="flex items-center gap-2 text-xs text-muted">
            <input type="checkbox" className="accent-[#D4A437]" {...register('remember')} />
            {t('auth.rememberMe')}
          </label>
          <Link
            to="/mot-de-passe-oublie"
            className="text-xs text-amber transition-colors hover:text-gold"
          >
            {t('auth.forgot')}
          </Link>
        </div>

        {error && (
          <p role="alert" className="text-sm text-danger">
            {t(error)}
          </p>
        )}

        <Button type="submit" size="lg" fullWidth loading={status === 'loading'}>
          {t('auth.login')}
        </Button>
      </form>

      <p className="mt-8 text-sm text-muted">
        {t('auth.noAccount')}{' '}
        <Link to="/inscription" className="text-amber transition-colors hover:text-gold">
          {t('auth.register')}
        </Link>
      </p>
    </div>
  )
}

export default Login
