import { useMemo } from 'react'
import { NavLink, Outlet, useNavigate } from 'react-router-dom'
import { useTranslation } from 'react-i18next'
import {
  FiBarChart2,
  FiGrid,
  FiHelpCircle,
  FiLayers,
  FiLogOut,
  FiSettings,
  FiShoppingBag,
  FiUsers,
} from 'react-icons/fi'
import type { IconType } from 'react-icons'
import { adminNav } from '@/config/navigation'
import { useAdminStaff } from '@/hooks/useAdminOrders'
import { LOGIN_PATH } from '@/lib/postLoginRouting'
import { cn, initialsOf } from '@/lib/utils'
import { useAuthStore } from '@/store/auth'

const icons: Record<string, IconType> = {
  grid: FiGrid,
  orders: FiShoppingBag,
  catalog: FiLayers,
  customers: FiUsers,
  analytics: FiBarChart2,
}

export function AdminLayout() {
  const { t } = useTranslation()
  const navigate = useNavigate()
  const year = new Date().getFullYear()
  const authUser = useAuthStore((state) => state.user)
  const logout = useAuthStore((state) => state.logout)
  const staffQuery = useAdminStaff()

  const staffUser = staffQuery.data?.user
  const displayName = staffUser
    ? `${staffUser.first_name} ${staffUser.last_name}`.trim()
    : authUser
      ? `${authUser.firstName} ${authUser.lastName}`.trim()
      : ''
  const avatarInitials = staffUser
    ? initialsOf(staffUser.first_name, staffUser.last_name)
    : authUser
      ? initialsOf(authUser.firstName, authUser.lastName)
      : '??'

  const roleLabel = useMemo(() => {
    const capabilities = staffQuery.data?.capabilities
    if (capabilities?.is_administrator) return t('admin.roleAdministrator')
    if (capabilities?.is_manager) return t('admin.roleManager')
    if (authUser?.role === 'admin') return t('admin.roleAdministrator')
    if (authUser?.role === 'manager') return t('admin.roleManager')
    return ''
  }, [authUser?.role, staffQuery.data?.capabilities, t])

  const handleLogout = () => {
    logout()
    navigate(LOGIN_PATH, { replace: true })
  }

  const logoutButton = (
    <button
      type="button"
      onClick={handleLogout}
      className="flex w-full items-center gap-3 rounded-md px-3 py-2.5 text-sm text-[#e7dccb]/70 transition-colors hover:bg-white/5 hover:text-danger focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-gold"
    >
      <FiLogOut aria-hidden="true" size={15} />
      {t('admin.logout')}
    </button>
  )

  return (
    <div className="flex min-h-screen bg-[#17110e] text-[#e7dccb]">
      <aside className="sticky top-0 hidden h-screen w-60 shrink-0 flex-col border-e border-white/6 bg-[#1d1512] px-4 py-7 md:flex">
        <div className="px-3">
          <p className="font-display text-xl tracking-[0.3em] text-gold">AUROUS</p>
          <p className="mt-1.5 text-[8px] uppercase tracking-[0.3em] text-[#e7dccb]/40">
            {t('admin.portal')}
          </p>
        </div>

        <nav aria-label={t('admin.portal')} className="mt-9 flex flex-col gap-1">
          {adminNav.map((item) => {
            const Icon = icons[item.icon] ?? FiGrid
            return (
              <NavLink
                key={item.to}
                to={item.to}
                end={item.to === '/admin'}
                className={({ isActive }) =>
                  cn(
                    'flex items-center gap-3 rounded-md px-3 py-2.5 text-sm transition-colors duration-300',
                    isActive
                      ? 'bg-linear-to-r from-gold to-[#b98d27] font-medium text-[#1d1512]'
                      : 'text-[#e7dccb]/55 hover:bg-white/5 hover:text-[#e7dccb]',
                  )
                }
              >
                <Icon aria-hidden="true" size={15} />
                {t(item.labelKey)}
              </NavLink>
            )
          })}
        </nav>

        <div className="mt-8 flex items-center gap-3 border-y border-white/6 py-4">
          <span className="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-gold/20 text-xs font-semibold text-gold">
            {avatarInitials}
          </span>
          <div className="min-w-0">
            <p className="truncate text-xs font-medium text-[#e7dccb]">{displayName || '—'}</p>
            {roleLabel ? (
              <p className="truncate text-[9px] uppercase tracking-[0.14em] text-[#e7dccb]/40">{roleLabel}</p>
            ) : null}
          </div>
        </div>

        <nav aria-label="Support" className="mt-4 flex flex-col gap-1">
          <span className="flex items-center gap-3 rounded-md px-3 py-2.5 text-sm text-[#e7dccb]/40">
            <FiSettings aria-hidden="true" size={15} />
            {t('admin.settings')}
          </span>
          <span className="flex items-center gap-3 rounded-md px-3 py-2.5 text-sm text-[#e7dccb]/40">
            <FiHelpCircle aria-hidden="true" size={15} />
            {t('admin.support')}
          </span>
        </nav>

        <div className="mt-auto flex flex-col gap-1 pt-4">
          {logoutButton}
          <NavLink
            to="/"
            className="rounded-md px-3 py-2.5 text-[10px] uppercase tracking-[0.18em] text-[#e7dccb]/40 transition-colors hover:text-gold"
          >
            ← {t('brand.name')}
          </NavLink>
        </div>
      </aside>

      <div className="flex min-w-0 flex-1 flex-col">
        <div className="flex flex-col gap-3 border-b border-white/6 px-5 py-4 md:hidden">
          <div className="flex items-center justify-between gap-3">
            <p className="font-display text-lg tracking-[0.25em] text-gold">AUROUS</p>
            <button
              type="button"
              onClick={handleLogout}
              className="flex shrink-0 items-center gap-2 rounded-md border border-white/10 px-3 py-2 text-[11px] uppercase tracking-[0.12em] text-[#e7dccb]/70 transition-colors hover:border-danger/40 hover:text-danger"
            >
              <FiLogOut aria-hidden="true" size={14} />
              {t('admin.logout')}
            </button>
          </div>
          <nav className="flex gap-3 overflow-x-auto no-scrollbar" aria-label={t('admin.portal')}>
            {adminNav.map((item) => (
              <NavLink
                key={item.to}
                to={item.to}
                end={item.to === '/admin'}
                className={({ isActive }) =>
                  cn(
                    'whitespace-nowrap text-[11px] uppercase tracking-[0.14em]',
                    isActive ? 'text-gold' : 'text-[#e7dccb]/50',
                  )
                }
              >
                {t(item.labelKey)}
              </NavLink>
            ))}
          </nav>
        </div>

        <main className="flex-1 px-5 py-7 md:px-9 md:py-9">
          <Outlet />
        </main>

        <footer className="border-t border-white/6 px-9 py-6 text-center text-[9px] uppercase tracking-[0.2em] text-[#e7dccb]/30">
          {t('admin.footer', { year })}
        </footer>
      </div>
    </div>
  )
}

export default AdminLayout
