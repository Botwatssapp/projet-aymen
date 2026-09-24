import { apiClient, USE_MOCKS } from './client'
import { blogPosts } from '@/data/blog'
import { faqEntries, reviews, testimonials } from '@/data/testimonials'
import { sleep } from '@/lib/utils'
import type { BlogPost, FaqEntry, Review, Testimonial } from '@/types'

export async function fetchBlogPosts(category?: string): Promise<BlogPost[]> {
  if (USE_MOCKS) {
    await sleep(180)
    return category ? blogPosts.filter((post) => post.category === category) : blogPosts
  }
  const { data } = await apiClient.get<BlogPost[]>('/blog', { params: { category } })
  return data
}

export async function fetchBlogPost(slug: string): Promise<BlogPost> {
  if (USE_MOCKS) {
    await sleep(180)
    const post = blogPosts.find((entry) => entry.slug === slug)
    if (!post) throw new Error('post-not-found')
    return post
  }
  const { data } = await apiClient.get<BlogPost>(`/blog/${slug}`)
  return data
}

export async function fetchTestimonials(): Promise<Testimonial[]> {
  if (USE_MOCKS) {
    await sleep(120)
    return testimonials
  }
  const { data } = await apiClient.get<Testimonial[]>('/testimonials')
  return data
}

export async function fetchFaq(): Promise<FaqEntry[]> {
  if (USE_MOCKS) {
    await sleep(120)
    return faqEntries
  }
  const { data } = await apiClient.get<FaqEntry[]>('/faq')
  return data
}

export async function fetchMyReviews(): Promise<Review[]> {
  if (USE_MOCKS) {
    await sleep(140)
    return reviews.slice(0, 3)
  }
  const { data } = await apiClient.get<Review[]>('/me/reviews')
  return data
}

export interface ContactPayload {
  fullName: string
  email: string
  subject: string
  message: string
}

export async function sendContactMessage(payload: ContactPayload): Promise<void> {
  if (USE_MOCKS) {
    await sleep(500)
    return
  }
  await apiClient.post('/contact', payload)
}

export async function subscribeNewsletter(email: string): Promise<void> {
  if (USE_MOCKS) {
    await sleep(400)
    return
  }
  await apiClient.post('/newsletter', { email })
}
