import { ProductCard } from './ProductCard'
import { ProductCardSkeleton } from '@/components/ui/Feedback'
import { cn } from '@/lib/utils'
import type { Product } from '@/types'

interface ProductGridProps {
  products: Product[]
  loading?: boolean
  skeletonCount?: number
  columns?: 2 | 3 | 4
  showRating?: boolean
  className?: string
}

const columnClasses: Record<2 | 3 | 4, string> = {
  2: 'grid-cols-1 sm:grid-cols-2',
  3: 'grid-cols-1 sm:grid-cols-2 lg:grid-cols-3',
  4: 'grid-cols-2 lg:grid-cols-4',
}

export function ProductGrid({
  products,
  loading = false,
  skeletonCount = 6,
  columns = 3,
  showRating = false,
  className,
}: ProductGridProps) {
  return (
    <div className={cn('grid gap-6', columnClasses[columns], className)}>
      {loading
        ? Array.from({ length: skeletonCount }, (_, index) => (
            <ProductCardSkeleton key={`skeleton-${index}`} />
          ))
        : products.map((product) => (
            <ProductCard key={product.id} product={product} showRating={showRating} />
          ))}
    </div>
  )
}

export default ProductGrid
