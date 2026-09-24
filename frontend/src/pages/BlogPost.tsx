import { Link, useParams } from 'react-router-dom'
import { useTranslation } from 'react-i18next'
import { FiArrowLeft } from 'react-icons/fi'
import { Badge } from '@/components/ui/Badge'
import { Breadcrumb } from '@/components/ui/Breadcrumb'
import { EmptyState, Skeleton } from '@/components/ui/Feedback'
import { ArticleCover } from '@/components/features/ArticleCover'
import { NewsletterForm } from '@/components/features/NewsletterForm'
import { blogPosts } from '@/data/blog'
import { useBlogPost } from '@/hooks/useContent'
import { useFormatters } from '@/hooks/useUi'
import { initialsOf } from '@/lib/utils'

export function BlogPost() {
  const { slug } = useParams<{ slug: string }>()
  const { t } = useTranslation()
  const { date } = useFormatters()
  const { data: post, isLoading, isError } = useBlogPost(slug)

  if (isLoading) {
    return (
      <div className="container-au space-y-5 py-14">
        <Skeleton className="h-4 w-40" />
        <Skeleton className="h-12 w-3/4" />
        <Skeleton className="h-72 w-full" />
      </div>
    )
  }

  if (isError || !post) {
    return (
      <div className="container-au py-20">
        <EmptyState
          title={t('errors.notFoundTitle')}
          description={t('errors.notFoundBody')}
          action={
            <Link to="/journal" className="text-sm text-amber hover:text-gold">
              {t('pages.blog')}
            </Link>
          }
        />
      </div>
    )
  }

  const related = blogPosts.filter((entry) => entry.slug !== post.slug).slice(0, 3)

  return (
    <>
      <div className="container-au py-8 lg:py-12">
        <Breadcrumb
          items={[
            { label: t('brand.name'), to: '/' },
            { label: t('pages.blog'), to: '/journal' },
            { label: post.title },
          ]}
        />

        <article className="mx-auto mt-8 max-w-3xl">
          <header>
            <div className="flex flex-wrap items-center gap-3">
              <Badge tone="gold">{post.category}</Badge>
              <span className="text-[10px] uppercase tracking-[0.16em] text-muted">
                {post.readingTime} min · {date(post.date)}
              </span>
            </div>
            <h1 className="mt-5 font-display text-4xl leading-tight md:text-5xl">{post.title}</h1>
            <p className="mt-5 text-base leading-relaxed text-muted">{post.excerpt}</p>

            <div className="mt-7 flex items-center gap-3 border-y border-line py-5">
              <span className="flex h-11 w-11 items-center justify-center rounded-full bg-sand font-display text-sm text-gold-deep">
                {initialsOf(post.author.split(' ')[0] ?? '', post.author.split(' ')[1] ?? '')}
              </span>
              <span>
                <span className="block text-sm text-dark-brown">{post.author}</span>
                <span className="block text-[10px] uppercase tracking-[0.14em] text-muted">
                  {post.authorRole}
                </span>
              </span>
            </div>
          </header>

          <div className="mt-8 aspect-16/9 overflow-hidden rounded-lg">
            <ArticleCover hue={post.hue} label={post.title} />
          </div>

          <div className="mt-10 space-y-8">
            {post.content.map((block, index) => (
              <section key={`${post.slug}-block-${index}`}>
                {block.heading && (
                  <h2 className="mb-3 font-display text-2xl">{block.heading}</h2>
                )}
                <div className="space-y-4">
                  {block.paragraphs.map((paragraph, paragraphIndex) => (
                    <p
                      key={`${index}-${paragraphIndex}`}
                      className="text-[15px] leading-loose text-muted"
                    >
                      {paragraph}
                    </p>
                  ))}
                </div>
              </section>
            ))}
          </div>

          <footer className="mt-10 flex flex-wrap gap-2 border-t border-line pt-6">
            {post.tags.map((tag) => (
              <Badge key={tag} tone="outline">
                #{tag}
              </Badge>
            ))}
          </footer>
        </article>

        <div className="mx-auto mt-10 max-w-3xl">
          <Link
            to="/journal"
            className="inline-flex items-center gap-2 text-xs uppercase tracking-[0.14em] text-muted transition-colors hover:text-amber"
          >
            <FiArrowLeft aria-hidden="true" className="rtl:rotate-180" />
            {t('pages.blog')}
          </Link>
        </div>
      </div>

      <section className="bg-sand/45 py-16">
        <div className="container-au">
          <h2 className="font-display text-2xl">{t('home.journalTitle')}</h2>
          <div className="mt-7 grid gap-6 sm:grid-cols-3">
            {related.map((entry) => (
              <article key={entry.slug}>
                <Link
                  to={`/journal/${entry.slug}`}
                  className="block aspect-16/10 overflow-hidden rounded-lg"
                >
                  <ArticleCover hue={entry.hue} label={entry.title} />
                </Link>
                <p className="mt-3 text-[10px] uppercase tracking-[0.16em] text-amber">
                  {entry.category}
                </p>
                <h3 className="mt-1.5 font-display text-lg leading-snug">
                  <Link to={`/journal/${entry.slug}`} className="link-underline">
                    {entry.title}
                  </Link>
                </h3>
              </article>
            ))}
          </div>

          <div className="mx-auto mt-14 max-w-md text-center">
            <p className="eyebrow">{t('home.newsletterEyebrow')}</p>
            <h2 className="mt-3 font-display text-2xl">{t('home.newsletterTitle')}</h2>
            <NewsletterForm className="mt-6" />
          </div>
        </div>
      </section>
    </>
  )
}

export default BlogPost
