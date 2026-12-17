import { Suspense, lazy, useEffect } from 'react'
import { Route, Routes, useLocation } from 'react-router-dom'
import { LoadingSpinner } from '@/components/ui/Feedback'
import { usePrefersReducedMotion } from '@/hooks/useUi'
import { AccountLayout } from '@/layouts/AccountLayout'
import { AdminLayout } from '@/layouts/AdminLayout'
import { AuthLayout } from '@/layouts/AuthLayout'
import { StoreLayout } from '@/layouts/StoreLayout'
import { AccountGuard } from '@/components/auth/AccountGuard'
import { AdminGuard } from '@/components/auth/AdminGuard'

const Home = lazy(() => import('@/pages/Home'))
const Shop = lazy(() => import('@/pages/Shop'))
const ProductDetail = lazy(() => import('@/pages/ProductDetail'))
const Cart = lazy(() => import('@/pages/Cart'))
const Checkout = lazy(() => import('@/pages/Checkout'))
const OrderSuccess = lazy(() => import('@/pages/OrderSuccess'))
const OrderTracking = lazy(() => import('@/pages/OrderTracking'))
const Rituals = lazy(() => import('@/pages/Rituals'))
const Blog = lazy(() => import('@/pages/Blog'))
const BlogPost = lazy(() => import('@/pages/BlogPost'))
const About = lazy(() => import('@/pages/About'))
const OurStory = lazy(() => import('@/pages/OurStory'))
const Contact = lazy(() => import('@/pages/Contact'))
const Faq = lazy(() => import('@/pages/Faq'))
const Privacy = lazy(() => import('@/pages/legal/Privacy'))
const Terms = lazy(() => import('@/pages/legal/Terms'))
const ShippingPolicy = lazy(() => import('@/pages/legal/ShippingPolicy'))
const ReturnPolicy = lazy(() => import('@/pages/legal/ReturnPolicy'))
const NotFound = lazy(() => import('@/pages/errors/NotFound'))
const ServerError = lazy(() => import('@/pages/errors/ServerError'))
const Maintenance = lazy(() => import('@/pages/errors/Maintenance'))

const Login = lazy(() => import('@/pages/auth/Login'))
const Register = lazy(() => import('@/pages/auth/Register'))
const ForgotPassword = lazy(() => import('@/pages/auth/ForgotPassword'))
const ResetPassword = lazy(() => import('@/pages/auth/ResetPassword'))

const Dashboard = lazy(() => import('@/pages/account/Dashboard'))
const Profile = lazy(() => import('@/pages/account/Profile'))
const Addresses = lazy(() => import('@/pages/account/Addresses'))
const Orders = lazy(() => import('@/pages/account/Orders'))
const OrderDetails = lazy(() => import('@/pages/account/OrderDetails'))
const ReturnsHistory = lazy(() => import('@/pages/account/ReturnsHistory'))
const Wishlist = lazy(() => import('@/pages/account/Wishlist'))
const MyReviews = lazy(() => import('@/pages/account/Reviews'))

const AdminDashboard = lazy(() => import('@/pages/admin/AdminDashboard'))
const AdminProducts = lazy(() => import('@/pages/admin/AdminProducts'))
const AdminOrders = lazy(() => import('@/pages/admin/AdminOrders'))
const AdminCustomers = lazy(() => import('@/pages/admin/AdminCustomers'))
const AdminAnalytics = lazy(() => import('@/pages/admin/AdminAnalytics'))
const AdminReturns = lazy(() => import('@/pages/admin/AdminReturns'))
const AdminInventory = lazy(() => import('@/pages/admin/AdminInventory'))

function RouteFallback() {
  return (
    <div className="flex min-h-[60vh] items-center justify-center">
      <LoadingSpinner />
    </div>
  )
}

function ScrollToTop() {
  const { pathname } = useLocation()
  const reduced = usePrefersReducedMotion()

  useEffect(() => {
    window.scrollTo({ top: 0, behavior: reduced ? 'auto' : 'smooth' })
  }, [pathname, reduced])

  return null
}

export function AppRoutes() {
  return (
    <>
      <ScrollToTop />
      <Suspense fallback={<RouteFallback />}>
        <Routes>
          <Route element={<StoreLayout />}>
            <Route index element={<Home />} />
            <Route path="boutique" element={<Shop />} />
            <Route path="produit/:slug" element={<ProductDetail />} />
            <Route path="panier" element={<Cart />} />
            <Route path="commande" element={<Checkout />} />
            <Route path="commande/confirmation" element={<OrderSuccess />} />
            <Route path="suivi-commande" element={<OrderTracking />} />
            <Route path="nos-rituels" element={<Rituals />} />
            <Route path="journal" element={<Blog />} />
            <Route path="journal/:slug" element={<BlogPost />} />
            <Route path="a-propos" element={<About />} />
            <Route path="notre-histoire" element={<OurStory />} />
            <Route path="contact" element={<Contact />} />
            <Route path="faq" element={<Faq />} />
            <Route path="confidentialite" element={<Privacy />} />
            <Route path="conditions" element={<Terms />} />
            <Route path="livraison" element={<ShippingPolicy />} />
            <Route path="retours" element={<ReturnPolicy />} />
            <Route path="erreur-serveur" element={<ServerError />} />
            <Route path="*" element={<NotFound />} />
          </Route>

          <Route element={<AuthLayout />}>
            <Route path="connexion" element={<Login />} />
            <Route path="inscription" element={<Register />} />
            <Route path="mot-de-passe-oublie" element={<ForgotPassword />} />
            <Route path="reinitialiser-mot-de-passe" element={<ResetPassword />} />
          </Route>

          <Route path="compte" element={<AccountGuard />}>
            <Route element={<AccountLayout />}>
              <Route index element={<Dashboard />} />
              <Route path="profil" element={<Profile />} />
              <Route path="adresses" element={<Addresses />} />
              <Route path="commandes" element={<Orders />} />
              <Route path="commandes/:reference" element={<OrderDetails />} />
              <Route path="retours" element={<ReturnsHistory />} />
              <Route path="favoris" element={<Wishlist />} />
              <Route path="avis" element={<MyReviews />} />
            </Route>
          </Route>

          <Route path="admin" element={<AdminGuard />}>
            <Route element={<AdminLayout />}>
              <Route index element={<AdminDashboard />} />
              <Route path="commandes" element={<AdminOrders />} />
              <Route path="orders" element={<AdminOrders />} />
              <Route path="catalogue" element={<AdminProducts />} />
              <Route path="retours" element={<AdminReturns />} />
              <Route path="inventaire" element={<AdminInventory />} />
              <Route path="clients" element={<AdminCustomers />} />
              <Route path="analyses" element={<AdminAnalytics />} />
            </Route>
          </Route>

          <Route path="maintenance" element={<Maintenance />} />
        </Routes>
      </Suspense>
    </>
  )
}

export default AppRoutes
