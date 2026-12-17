import { Navigate, Outlet, useLocation } from 'react-router-dom'
import { useQuery } from '@tanstack/react-query'
import { fetchAdminMe } from '@/api/admin'
import { adminMeQueryKey } from '@/api/adminSessionQueries'
import { LoadingSpinner } from '@/components/ui/Feedback'
import { LOGIN_PATH, STAFF_HOME_PATH } from '@/lib/postLoginRouting'
import { useAuthStore } from '@/store/auth'
import { resolveAccountGuardDecision } from './accountGuardLogic'

export function AccountGuard() {
  const location = useLocation()
  const token = useAuthStore((state) => state.token)
  const user = useAuthStore((state) => state.user)

  const { data, isLoading, error } = useQuery({
    queryKey: adminMeQueryKey(token),
    queryFn: fetchAdminMe,
    enabled: Boolean(token) && Boolean(user),
    retry: false,
    staleTime: 60_000,
  })

  const decision = resolveAccountGuardDecision({
    hasToken: Boolean(token),
    hasUser: Boolean(user),
    isLoading,
    data,
    error,
  })

  if (decision.kind === 'redirect_login') {
    return <Navigate to={LOGIN_PATH} replace state={{ from: location.pathname }} />
  }

  if (decision.kind === 'loading') {
    return (
      <div className="flex min-h-[60vh] items-center justify-center bg-cream-warm">
        <LoadingSpinner />
      </div>
    )
  }

  if (decision.kind === 'redirect_staff_home') {
    return <Navigate to={STAFF_HOME_PATH} replace />
  }

  return <Outlet />
}