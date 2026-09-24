import { Outlet } from 'react-router-dom'
import { AnnouncementBar } from '@/components/layout/AnnouncementBar'
import { Footer } from '@/components/layout/Footer'
import { Navbar } from '@/components/layout/Navbar'
import { CartDrawer } from '@/components/features/CartDrawer'
import { SearchOverlay } from '@/components/features/SearchBar'

export function StoreLayout() {
  return (
    <div className="flex min-h-screen flex-col bg-cream">
      <a
        href="#main"
        className="sr-only focus:not-sr-only focus:absolute focus:start-4 focus:top-4 focus:z-[300] focus:rounded-full focus:bg-dark-brown focus:px-5 focus:py-2.5 focus:text-xs focus:text-cream"
      >
        Aller au contenu principal
      </a>
      <AnnouncementBar />
      <Navbar />
      <main id="main" className="flex-1">
        <Outlet />
      </main>
      <Footer />
      <CartDrawer />
      <SearchOverlay />
    </div>
  )
}

export default StoreLayout
