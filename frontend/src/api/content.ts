import { apiClient, USE_MOCKS } from './client'
import { apiGet, apiGetPaginated } from './http'
import { unwrapApiData } from './envelope'
import { mapCmsPostToBlogPost, parseFaqFromPageBody, type ApiCmsPost } from './cmsMapper'
import { blogPosts } from '@/data/blog'
import { faqEntries, reviews, testimonials } from '@/data/testimonials'
import { sleep } from '@/lib/utils'
import type { BlogPost, FaqEntry, Review, Testimonial } from '@/types'

export async function fetchBlogPosts(category?: string): Promise<BlogPost[]> {
  if (USE_MOCKS) {
    await sleep(180)
    return category ? blogPosts.filter((post) => post.category === category) : blogPosts
  }

  const { items } = await apiGetPaginated<ApiCmsPost>('/posts', {
    params: {
      category: category && category !== 'Tous' ? category : undefined,
      per_page: 50,
    },
  })

  return items.map((row) => mapCmsPostToBlogPost(row))
}

export async function fetchBlogPost(slug: string): Promise<BlogPost> {
  if (USE_MOCKS) {
    await sleep(180)
    const post = blogPosts.find((entry) => entry.slug === slug)
    if (!post) throw new Error('post-not-found')
    return post
  }

  const row = await apiGet<ApiCmsPost>(`/posts/${slug}`)
  return mapCmsPostToBlogPost(row, true)
}

export async function fetchTestimonials(): Promise<Testimonial[]> {
  if (USE_MOCKS) {
    await sleep(120)
    return testimonials
  }

  const page = await apiGet<{ body?: string }>('/pages/temoignages').catch(() => null)
  if (!page?.body) return []

  try {
    const parsed = JSON.parse(page.body) as { items?: Testimonial[] }
    return Array.isArray(parsed.items) ? parsed.items : []
  } catch {
    return []
  }
}

export async function fetchFaq(): Promise<FaqEntry[]> {
  if (USE_MOCKS) {
    await sleep(120)
    return faqEntries
  }

  try {
    const page = await apiGet<{ body?: string }>('/pages/faq')
    if (!page.body) return []
    return parseFaqFromPageBody(page.body)
  } catch {
    return []
  }
}

export async function fetchMyReviews(): Promise<Review[]> {
  if (USE_MOCKS) {
    await sleep(140)
    return reviews.slice(0, 3)
  }

  return []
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
  await apiClient.post('/contact', {
    full_name: payload.fullName,
    email: payload.email,
    subject: payload.subject,
    message: payload.message,
  })
}

export async function subscribeNewsletter(email: string): Promise<void> {
  if (USE_MOCKS) {
    await sleep(400)
    return
  }
  const { data } = await apiClient.post('/newsletter', { email })
  unwrapApiData(data)
}