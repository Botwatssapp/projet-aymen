import { useMutation, useQuery } from '@tanstack/react-query'
import type { UseMutationResult, UseQueryResult } from '@tanstack/react-query'
import {
  fetchBlogPost,
  fetchBlogPosts,
  fetchFaq,
  fetchMyReviews,
  fetchTestimonials,
  sendContactMessage,
  subscribeNewsletter,
} from '@/api/content'
import type { ContactPayload } from '@/api/content'
import type { BlogPost, FaqEntry, Review, Testimonial } from '@/types'

export function useBlogPosts(category?: string): UseQueryResult<BlogPost[]> {
  return useQuery({
    queryKey: ['blog', 'list', category ?? 'all'],
    queryFn: () => fetchBlogPosts(category),
  })
}

export function useBlogPost(slug: string | undefined): UseQueryResult<BlogPost> {
  return useQuery({
    queryKey: ['blog', 'detail', slug ?? ''],
    queryFn: () => fetchBlogPost(slug as string),
    enabled: Boolean(slug),
  })
}

export function useTestimonials(): UseQueryResult<Testimonial[]> {
  return useQuery({ queryKey: ['testimonials'], queryFn: fetchTestimonials })
}

export function useFaq(): UseQueryResult<FaqEntry[]> {
  return useQuery({ queryKey: ['faq'], queryFn: fetchFaq })
}

export function useMyReviews(): UseQueryResult<Review[]> {
  return useQuery({ queryKey: ['me', 'reviews'], queryFn: fetchMyReviews })
}

export function useContactMutation(): UseMutationResult<void, Error, ContactPayload> {
  return useMutation({ mutationFn: sendContactMessage })
}

export function useNewsletterMutation(): UseMutationResult<void, Error, string> {
  return useMutation({ mutationFn: subscribeNewsletter })
}
