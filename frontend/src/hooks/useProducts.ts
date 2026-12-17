import { useQuery } from '@tanstack/react-query'
import type { UseQueryResult } from '@tanstack/react-query'
import {
  fetchFeaturedProducts,
  fetchProductBySlug,
  fetchProductReviews,
  fetchProducts,
  fetchRelatedProducts,
} from '@/api/products'
import type { Paginated, Product, ProductQuery, Review } from '@/types'

export const productKeys = {
  all: ['products'] as const,
  list: (query: ProductQuery) => ['products', 'list', query] as const,
  detail: (slug: string) => ['products', 'detail', slug] as const,
  featured: (limit: number) => ['products', 'featured', limit] as const,
  related: (slug: string) => ['products', 'related', slug] as const,
  reviews: (slug: string) => ['products', 'reviews', slug] as const,
}

export function useProducts(query: ProductQuery): UseQueryResult<Paginated<Product>> {
  return useQuery({
    queryKey: productKeys.list(query),
    queryFn: () => fetchProducts(query),
    placeholderData: (previous) => previous,
  })
}

export function useProduct(slug: string | undefined): UseQueryResult<Product> {
  return useQuery({
    queryKey: productKeys.detail(slug ?? ''),
    queryFn: () => fetchProductBySlug(slug as string),
    enabled: Boolean(slug),
  })
}

export function useFeaturedProducts(limit = 3): UseQueryResult<Product[]> {
  return useQuery({
    queryKey: productKeys.featured(limit),
    queryFn: () => fetchFeaturedProducts(limit),
  })
}

export function useRelatedProducts(slug: string | undefined, limit = 4): UseQueryResult<Product[]> {
  return useQuery({
    queryKey: productKeys.related(slug ?? ''),
    queryFn: () => fetchRelatedProducts(slug as string, limit),
    enabled: Boolean(slug),
  })
}

export function useProductReviews(
  slug: string | undefined,
  productName?: string,
): UseQueryResult<Review[]> {
  return useQuery({
    queryKey: productKeys.reviews(slug ?? ''),
    queryFn: () => fetchProductReviews(slug as string, productName),
    enabled: Boolean(slug),
  })
}
