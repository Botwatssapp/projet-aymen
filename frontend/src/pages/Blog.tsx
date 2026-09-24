import { useState } from 'react'
import { Link } from 'react-router-dom'
import { useTranslation } from 'react-i18next'
import { FiArrowUpRight } from 'react-icons/fi'
import { buttonStyles } from '@/components/ui/Button'
import { EmptyState, Skeleton } from '@/components/ui/Feedback'
import { ArticleCover } from '@/components/features/ArticleCover'
import { NewsletterForm } from '@/components/features/NewsletterForm'
import { blogCategories } from '@/data/blog'
import { useBlogPosts } from '@/hooks/useContent'
import { useFormatters } from '@/hooks/useUi'
import { cn } from '@/lib/utils'

export function Blog() {
  const { t } = useTranslation()
  const { shortDate } = useFormatters()
  const [category, setCategory] = useState<string>(blogCategories[0])

  const filter = category === blogCategories[0] ? undefined : category
  const { data, isLoading } = useBlogPosts(filter)

  const posts = data ?? []
  const featured = posts.find((post) => post.featured) ?? posts[0]
  const rest = posts.filter((post) => post.slug !== featured?.slug)

  return (
    <div className="container-au py-10 lg:py-14">
      <header className="max-w-2xl">
        <p className="eyebrow">{t('home.journalTitle')}</p>
        <h1 className="mt-4 font-display text-4xl md:text-5xl">{t('pages.blog')}</h1>
        <p className="mt-3 text-sm text-muted">{t('home.journalSubtitle')}</p>
      </header>

      {/* Featured */}
      {isLoading ? (
        <Skeleton className="mt-10 h-80 w-full" />
      ) : featured ? (
        <article className="relative mt-10 overflow-hidden rounded-[1.75rem]">
          <div className="absolute inset-0">
            <ArticleCover hue={featured.hue} />
          </div>
          <div className="relative flex min-h-80 items-end p-6 sm:p-10">
            <div className="max-w-xl rounded-xl border border-white/15 bg-deep-brown/55 p-7 backdrop-blur-sm">
              <p className="eyebrow text-gold">{featured.category}</p>
              <h2 className="mt-3 font-display text-3xl text-cream md:text-4xl">
                <Link to={`/journal/${featured.slug}`} className="link-underline">
                  {featured.title}
                </Link>
              </h2>
              <p className="mt-4 line-clamp-2 text-sm text-cream/70">{featured.excerpt}</p>
              <Link
                to={`/journal/${featured.slug}`}
                className={`${buttonStyles('primary', 'md')} mt-6`}
              >
                {t('common.readMore')}
              </Link>
            </div>
          </div>
        </article>
      ) : null}

      {/* Category filter */}
      <div className="mt-10 flex flex-wrap items-center gap-2.5">
        {blogCategories.map((entry) => (
          <button
            key={entry}
            type="button"
            onClick={() => setCategory(entry)}
            aria-pressed={entry === category}
            className={cn(
              'rounded-full border px-4 py-2 text-[11px] uppercase tracking-[0.14em] transition-all duration-300',
              entry === category
                ? 'border-gold bg-gold text-deep-brown'
                : 'border-line bg-white text-muted hover:border-gold/50',
            )}
          >
            {entry}
          </button>
        ))}
      </div>

      {/* Grid */}
      {!isLoading && rest.length === 0 ? (
        <EmptyState className="mt-10" title={t('shop.emptyTitle')} />
      ) : (
        <div className="mt-8 grid gap-7 sm:grid-cols-2 lg:grid-cols-3">
          {isLoading
            ? Array.from({ length: 3 }, (_, index) => (
                <Skeleton key={index} className="h-72 w-full" />
              ))
            : rest.map((post) => (
                <article key={post.slug} className="group">
                  <Link
                    to={`/journal/${post.slug}`}
                    className="block aspect-16/10 overflow-hidden rounded-lg"
                  >
                    <ArticleCover
                      hue={post.hue}
                      label={post.title}
                      className="transition-transform duration-700 ease-[cubic-bezier(.22,1,.36,1)] group-hover:scale-105 motion-reduce:group-hover:scale-100"
                    />
                  </Link>
                  <div className="mt-4 flex items-center gap-3 text-[10px] uppercase tracking-[0.16em]">
                    <span className="text-amber">{post.category}</span>
                    <span className="text-muted">{post.readingTime} min</span>
                  </div>
                  <h2 className="mt-2 font-display text-xl leading-snug">
                    <Link to={`/journal/${post.slug}`} className="link-underline">
                      {post.title}
                    </Link>
                  </h2>
                  <p className="mt-2 line-clamp-3 text-sm text-muted">{post.excerpt}</p>
                  <div className="mt-3 flex items-center justify-between text-[10px] uppercase tracking-[0.14em] text-muted">
                    <span>{shortDate(post.date)}</span>
                    <Link
                      to={`/journal/${post.slug}`}
                      className="flex items-center gap-1.5 text-amber transition-colors hover:text-gold"
                    >
                      {t('common.readMore')}
                      <FiArrowUpRight aria-hidden="true" size={12} />
                    </Link>
                  </div>
                </article>
              ))}
        </div>
      )}

      {/* Newsletter */}
      <section className="relative mt-16 overflow-hidden rounded-[1.75rem] bg-linear-to-br from-[#c79a2f] via-gold to-[#e6c574] px-6 py-14 text-center">
        <div className="pattern-arches absolute inset-0 opacity-40" aria-hidden="true" />
        <div className="relative mx-auto max-w-lg">
          <h2 className="font-display text-3xl text-deep-brown">{t('home.newsletterTitle')}</h2>
          <p className="mt-3 text-sm text-deep-brown/75">{t('home.newsletterBody')}</p>
          <NewsletterForm className="mx-auto mt-7 max-w-md" />
        </div>
      </section>
    </div>
  )
}

export default Blog
