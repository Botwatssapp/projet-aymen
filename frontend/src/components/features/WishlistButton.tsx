import { useTranslation } from 'react-i18next'
import { FiHeart } from 'react-icons/fi'
import { USE_MOCKS } from '@/api/client'
import { useAuthStore } from '@/store/auth'
import { useUiStore } from '@/store/ui'
import { useWishlistStore } from '@/store/wishlist'
import { cn } from '@/lib/utils'
import type { Product } from '@/types'

interface WishlistButtonProps {
  product: Product
  className?: string
  size?: number
}

export function WishlistButton({ product, className, size = 16 }: WishlistButtonProps) {
  const { t } = useTranslation()
  const entries = useWishlistStore((state) => state.entries)
  const toggle = useWishlistStore((state) => state.toggle)
  const pushToast = useUiStore((state) => state.pushToast)
  const token = useAuthStore((state) => state.token)

  const active = entries.some((entry) => entry.productId === product.id)

  const onClick = () => {
    if (!USE_MOCKS && !token) {
      pushToast({
        tone: 'error',
        title: t('auth.login'),
        description: t('account.wishlist'),
      })
      return
    }

    void toggle(product).then((added) => {
      pushToast({
        tone: 'success',
        title: added ? t('common.addToWishlist') : t('common.removeFromWishlist'),
        description: product.name,
      })
    })
  }

  return (
    <button
      type="button"
      onClick={onClick}
      aria-pressed={active}
      aria-label={active ? t('common.removeFromWishlist') : t('common.addToWishlist')}
      className={cn(
        'flex h-10 w-10 items-center justify-center rounded-full border border-line bg-white/90 backdrop-blur-sm transition-all duration-300 hover:border-gold',
        active ? 'text-danger' : 'text-muted hover:text-dark-brown',
        className,
      )}
    >
      <FiHeart size={size} className={active ? 'fill-current' : undefined} aria-hidden="true" />
    </button>
  )
}

export default WishlistButton
