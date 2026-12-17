import type { BlogPost, FaqEntry } from '@/types'

export interface ApiCmsPost {
  id: string
  title: string
  slug: string
  excerpt?: string | null
  body?: string | null
  cover?: string | null
  published_at?: string | null
  reading_minutes?: number | null
  category?: { name: string; slug: string } | null
  author?: string | null
  tags?: { name: string; slug: string }[]
}

function hueFromSlug(slug: string): number {
  let hash = 0
  for (let i = 0; i < slug.length; i += 1) {
    hash = (hash * 31 + slug.charCodeAt(i)) % 360
  }
  return hash
}

export function mapCmsPostToBlogPost(api: ApiCmsPost, includeBody = false): BlogPost {
  const paragraphs =
    includeBody && api.body
      ? api.body
          .split(/\n\n+/)
          .map((p) => p.trim())
          .filter(Boolean)
      : []

  return {
    slug: api.slug,
    title: api.title,
    excerpt: api.excerpt ?? '',
    category: api.category?.name ?? 'Journal',
    readingTime: api.reading_minutes ?? 5,
    date: api.published_at?.slice(0, 10) ?? '',
    author: api.author ?? 'AUROUS',
    authorRole: 'Maison AUROUS',
    hue: hueFromSlug(api.slug),
    content: paragraphs.length ? [{ paragraphs }] : [{ paragraphs: [api.excerpt ?? ''] }],
    tags: (api.tags ?? []).map((t) => t.name),
    featured: false,
  }
}

export function parseFaqFromPageBody(body: string): FaqEntry[] {
  try {
    const parsed = JSON.parse(body) as { entries?: FaqEntry[] }
    if (Array.isArray(parsed.entries)) {
      return parsed.entries
    }
  } catch {
    /* markdown fallback below */
  }

  const entries: FaqEntry[] = []
  const blocks = body.split(/\n## /).filter(Boolean)
  for (const block of blocks) {
    const lines = block.split('\n').map((l) => l.trim()).filter(Boolean)
    if (lines.length < 2) continue
    const heading = lines[0].replace(/^#+\s*/, '')
    entries.push({
      group: 'FAQ',
      question: heading,
      answer: lines.slice(1).join(' '),
    })
  }

  return entries
}