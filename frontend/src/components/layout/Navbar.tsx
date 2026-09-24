import { useEffect, useState } from 'react'
import { Link, NavLink as RouterNavLink, useLocation } from 'react-router-dom'
import { useTranslation } from 'react-i18next'
import { FiHeart, FiMenu, FiSearch, FiShoppingBag, FiUser, FiX } from 'react-icons/fi'
import { Logo } from './Logo'
import { CurrencySelector } from '@/components/features/CurrencySelector'
import { LanguageSelector } from '@/components/features/LanguageSelector'
import { primaryNav } from '@/config/navigation'
import { useCartStore } from '@/store/cart'
import { useAuthStore } from '@/store/auth'
import { useUiStore } from '@/store/ui'
import { useWishlistStore } from '@/store/wishlist'
import { cn } from '@/lib/utils'

export function Navbar() {
  const { t } = useTranslation()
  const location = useLocation()
  const [scrolled, setScrolled] = useState(false)

  const lines = useCartStore((state) => state.lines)
  const wishlistCount = useWishlistStore((state) => state.entries.length)
  const user = useAuthStore((state) => state.user)
  const openCartDrawer = useUiStore((state) => state.openCartDrawer)
  const toggleSearch = useUiStore((state) => state.toggleSearch)
  const mobileMenuOpen = useUiStore((state) => state.mobileMenuOpen)
  const toggleMobileMenu = useUiStore((state) => state.toggleMobileMenu)

  const itemCount = lines.reduce((sum, line) => sum + line.quantity, 0)

  useEffect(() => {
    const onScroll = () => setScrolled(window.scrollY > 12)
    onScroll()
    window.addEventListener('scroll', onScroll, { passive: true })
    return () => window.removeEventListener('scroll', onScroll)
  }, [])

  useEffect(() => {
    toggleMobileMenu(false)
  }, [location.pathname, toggleMobileMenu])

  return (
    <header
      className={cn(
        'sticky top-0 z-50 border-b transition-all duration-500',
        scrolled
          ? 'border-line bg-cream/92 shadow-soft backdrop-blur-md'
          : 'border-transparent bg-cream',
      )}
    >
      <div className="container-au flex h-16 items-center justify-between gap-6 md:h-20">
        <div className="flex items-center gap-10">
          <Logo />
          <nav aria-label={t('nav.menu')} className="hidden items-center gap-7 lg:flex">
            {primaryNav.map((link) => (
              <RouterNavLink
                key={link.to}
                to={link.to}
                className={({ isActive }) =>
                  cn(
                    'link-underline pb-0.5 font-display text-[15px] transition-colors duration-300',
                    isActive ? 'text-amber' : 'text-dark-brown hover:text-amber',
                  )
                }
              >
                {t(link.labelKey)}
              </RouterNavLink>
            ))}
          </nav>
        </div>

        <div className="flex items-center gap-1">
          <div className="hidden items-center gap-1 xl:flex">
            <CurrencySelector />
            <LanguageSelector />
          </div>

          <button
            type="button"
            onClick={() => toggleSearch(true)}
            aria-label={t('nav.search')}
            className="rounded-full p-2.5 text-dark-brown transition-colors hover:bg-sand/70"
          >
            <FiSearch size={17} />
          </button>

          <Link
            to="/compte/favoris"
            aria-label={t('nav.wishlist')}
            className="relative rounded-full p-2.5 text-dark-brown transition-colors hover:bg-sand/70"
          >
            <FiHeart size={17} />
            {wishlistCount > 0 && <CountBadge value={wishlistCount} />}
          </Link>

          <button
            type="button"
            onClick={openCartDrawer}
            aria-label={`${t('nav.cart')} (${itemCount})`}
            className="relative rounded-full p-2.5 text-dark-brown transition-colors hover:bg-sand/70"
          >
            <FiShoppingBag size={17} />
            {itemCount > 0 && <CountBadge value={itemCount} />}
          </button>

          <Link
            to={user ? '/compte' : '/connexion'}
            aria-label={t('nav.account')}
            className="rounded-full p-2.5 text-dark-brown transition-colors hover:bg-sand/70"
          >
            <FiUser size={17} />
          </Link>

          <button
            type="button"
            onClick={() => toggleMobileMenu()}
            aria-label={mobileMenuOpen ? t('nav.close') : t('nav.menu')}
            aria-expanded={mobileMenuOpen}
            className="rounded-full p-2.5 text-dark-brown transition-colors hover:bg-sand/70 lg:hidden"
          >
            {mobileMenuOpen ? <FiX size={18} /> : <FiMenu size={18} />}
          </button>
        </div>
      </div>

      {mobileMenuOpen && (
        <div className="animate-fade border-t border-line bg-cream lg:hidden">
          <nav aria-label={t('nav.menu')} className="container-au flex flex-col py-4">
            {primaryNav.map((link) => (
              <RouterNavLink
                key={link.to}
                to={link.to}
                className={({ isActive }) =>
                  cn(
                    'border-b border-line/60 py-3.5 font-display text-lg',
                    isActive ? 'text-amber' : 'text-dark-brown',
                  )
                }
              >
                {t(link.labelKey)}
              </RouterNavLink>
            ))}
            <div className="flex items-center gap-2 pt-4">
              <CurrencySelector />
              <LanguageSelector />
            </div>
          </nav>
        </div>
      )}
    </header>
  )
}

function CountBadge({ value }: { value: number }) {
  return (
    <span className="absolute end-0.5 top-0.5 flex h-4 min-w-4 items-center justify-center rounded-full bg-gold px-1 text-[9px] font-semibold text-deep-brown">
      {value}
    </span>
  )
}

export default Navbar
