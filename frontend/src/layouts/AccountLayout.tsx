import { NavLink, Navigate, Outlet } from 'react-router-dom'
import { useTranslation } from 'react-i18next'
import { FiLogOut } from 'react-icons/fi'
import { AnnouncementBar } from '@/components/layout/AnnouncementBar'
import { Footer } from '@/components/layout/Footer'
import { Navbar } from '@/components/layout/Navbar'
import { CartDrawer } from '@/components/features/CartDrawer'
import { SearchOverlay } from '@/components/features/SearchBar'
import { accountNav } from '@/config/navigation'
import { useAuthStore } from '@/store/auth'
import { cn, initialsOf } from '@/lib/utils'

export function AccountLayout() {
  const { t } = useTranslation()
  const user = useAuthStore((state) => state.user)
  const logout = useAuthStore((state) => state.logout)

  if (!user) return <Navigate to="/connexion" replace />

  return (
    <div className="flex min-h-screen flex-col bg-cream-warm">
      <AnnouncementBar />
      <Navbar />

      <main className="container-au flex-1 py-10 lg:py-14">
        <div className="grid gap-10 lg:grid-cols-[240px_1fr]">
          <aside>
            <div className="flex items-center gap-3 rounded-lg border border-line bg-white p-4">
              <span className="flex h-11 w-11 items-center justify-center rounded-full bg-sand font-display text-base text-gold-deep">
                {initialsOf(user.firstName, user.lastName)}
              </span>
              <div className="min-w-0">
                <p className="truncate font-display text-base">
                  {user.firstName} {user.lastName}
                </p>
                <p className="truncate text-[10px] uppercase tracking-[0.14em] text-muted">
                  {user.tier}
                </p>
              </div>
            </div>

            <nav aria-label={t('nav.account')} className="mt-4 flex flex-col">
              {accountNav.map((link) => (
                <NavLink
                  key={link.to}
                  to={link.to}
                  end={link.to === '/compte'}
                  className={({ isActive }) =>
                    cn(
                      'rounded-md px-4 py-2.5 text-sm transition-colors duration-300',
                      isActive
                        ? 'bg-sand/80 font-medium text-amber'
                        : 'text-muted hover:bg-sand/40 hover:text-dark-brown',
                    )
                  }
                >
                  {t(link.labelKey)}
                </NavLink>
              ))}
              <button
                type="button"
                onClick={logout}
                className="mt-2 flex items-center gap-2 rounded-md px-4 py-2.5 text-start text-sm text-muted transition-colors hover:bg-sand/40 hover:text-danger"
              >
                <FiLogOut size={14} aria-hidden="true" />
                {t('auth.logout')}
              </button>
            </nav>
          </aside>

          <div className="min-w-0">
            <Outlet />
          </div>
        </div>
      </main>

      <Footer />
      <CartDrawer />
      <SearchOverlay />
    </div>
  )
}

export default AccountLayout
