import { Navigate, Outlet, useLocation } from 'react-router-dom'
import { useQuery } from '@tanstack/react-query'
import { fetchAdminMe } from '@/api/admin'
import { adminMeQueryKey } from '@/api/adminSessionQueries'
import { USE_MOCKS } from '@/api/client'
import { LOGIN_PATH } from '@/lib/postLoginRouting'
import { ApiClientError } from '@/api/errors'
import { LoadingSpinner } from '@/components/ui/Feedback'
import { useAuthStore } from '@/store/auth'

function canAccessAdminMocks(role: string | undefined): boolean {
  return role === 'admin' || role === 'manager'
}

export function AdminGuard() {
  const location = useLocation()
  const token = useAuthStore((state) => state.token)
  const user = useAuthStore((state) => state.user)

  const { data, isLoading, error } = useQuery({
    queryKey: adminMeQueryKey(token),
    queryFn: fetchAdminMe,
    enabled: Boolean(token) && !USE_MOCKS,
    retry: false,
    staleTime: 60_000,
  })

  if (!token || !user) {
    return <Navigate to={LOGIN_PATH} replace state={{ from: location.pathname }} />
  }

  if (USE_MOCKS) {
    if (!canAccessAdminMocks(user.role)) {
      return <Navigate to="/" replace />
    }
    return <Outlet />
  }

  if (isLoading) {
    return (
      <div className="flex min-h-screen items-center justify-center bg-[#17110e]">
        <LoadingSpinner />
      </div>
    )
  }

  const apiError = error instanceof ApiClientError ? error : null
  const isForbidden = apiError?.status === 403
  const isUnauthenticated = apiError?.status === 401

  if (isUnauthenticated) {
    return <Navigate to={LOGIN_PATH} replace state={{ from: location.pathname }} />
  }

  if (isForbidden || !data?.capabilities?.backoffice) {
    return <Navigate to="/" replace />
  }

  return <Outlet />
}