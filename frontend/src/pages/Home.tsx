import { Link } from 'react-router-dom'
import { useTranslation } from 'react-i18next'
import {
  FiArrowRight,
  FiAward,
  FiDroplet,
  FiTruck,
  FiUsers,
} from 'react-icons/fi'
import type { IconType } from 'react-icons'
import { buttonStyles } from '@/components/ui/Button'
import { ProductGrid } from '@/components/features/ProductGrid'
import { ProductImage } from '@/components/ui/ProductImage'
import { NewsletterForm } from '@/components/features/NewsletterForm'
import { SectionHeading } from '@/components/ui/SectionHeading'
import { CATEGORY_LABELS } from '@/data/products'
import { useFeaturedProducts } from '@/hooks/useProducts'
import { useTestimonials } from '@/hooks/useContent'
import { useReveal } from '@/hooks/useUi'
import { localeKey } from '@/lib/utils'
import type { ProductCategory, VesselKind } from '@/types'

const TRUST: { icon: IconType; titleKey: string; bodyKey: string }[] = [
  { icon: FiDroplet, titleKey: 'home.trustCold', bodyKey: 'home.trustColdDesc' },
  { icon: FiUsers, titleKey: 'home.trustCoop', bodyKey: 'home.trustCoopDesc' },
  { icon: FiAward, titleKey: 'home.trustPure', bodyKey: 'home.trustPureDesc' },
  { icon: FiTruck, titleKey: 'home.trustShip', bodyKey: 'home.trustShipDesc' },
]

const CATEGORY_TILES: { category: ProductCategory; vessel: VesselKind; hue: number }[] = [
  { category: 'pure-argan', vessel: 'dropper', hue: 38 },
  { category: 'facial-rituals', vessel: 'jar', hue: 30 },
  { category: 'body-elixirs', vessel: 'bottle', hue: 42 },
  { category: 'hair-care', vessel: 'tube', hue: 26 },
]

export function Home() {
  const { t, i18n } = useTranslation()
  const featured = useFeaturedProducts(3)
  const testimonials = useTestimonials()

  const heritageRef = useReveal<HTMLDivElement>()
  const categoriesRef = useReveal<HTMLDivElement>()
  const locale = localeKey(i18n.language)

  return (
    <>
      {/* ---------------------------------------------------------------- Hero */}
      <section className="relative overflow-hidden bg-deep-brown">
        <div className="pattern-zellige absolute inset-0 opacity-35" aria-hidden="true" />
        <div
          className="absolute inset-0 bg-[radial-gradient(ellipse_at_72%_28%,rgba(212,164,55,0.32),transparent_58%),radial-gradient(ellipse_at_10%_90%,rgba(201,123,42,0.22),transparent_55%)]"
          aria-hidden="true"
        />

        <div className="container-au relative grid items-center gap-12 py-20 lg:grid-cols-[1.05fr_1fr] lg:py-28">
          <div className="animate-fade-up">
            <p className="eyebrow text-gold">{t('home.heroEyebrow')}</p>
            <h1 className="mt-5 font-display text-[clamp(2.6rem,7vw,4.9rem)] leading-[1.02] text-cream">
              {t('home.heroTitle')}
            </h1>
            <div className="rule-gold mt-7 w-32" />
            <p className="mt-7 max-w-lg text-base leading-relaxed text-cream/70">
              {t('home.heroSubtitle')}
            </p>
            <div className="mt-10 flex flex-wrap items-center gap-4">
              <Link to="/boutique" className={buttonStyles('primary', 'lg')}>
                {t('home.heroCta')}
              </Link>
              <Link
                to="/notre-histoire"
                className="inline-flex items-center gap-2 border-b border-cream/30 pb-1 text-[11px] uppercase tracking-[0.18em] text-cream/80 transition-colors hover:border-gold hover:text-gold"
              >
                {t('home.heroCtaSecondary')}
                <FiArrowRight aria-hidden="true" className="rtl:rotate-180" />
              </Link>
            </div>
          </div>

          <div className="relative mx-auto w-full max-w-md">
            <div className="absolute -inset-6 rounded-[3rem] bg-gold/10 blur-2xl" aria-hidden="true" />
            <div className="relative overflow-hidden rounded-[2rem] border border-gold/25 shadow-[0_40px_90px_rgba(0,0,0,0.45)]">
              <ProductImage vessel="dropper" hue={38} alt={t('home.heroTitle')} />
            </div>
          </div>
        </div>

        {/* Trust strip */}
        <div className="relative border-t border-white/8">
          <ul className="container-au grid gap-px py-2 sm:grid-cols-2 lg:grid-cols-4">
            {TRUST.map((item) => (
              <li key={item.titleKey} className="flex items-center gap-3.5 px-1 py-5">
                <span className="flex h-10 w-10 shrink-0 items-center justify-center rounded-full border border-gold/30 text-gold">
                  <item.icon size={16} aria-hidden="true" />
                </span>
                <span>
                  <span className="block text-[11px] font-medium uppercase tracking-[0.16em] text-cream">
                    {t(item.titleKey)}
                  </span>
                  <span className="block text-xs text-cream/50">{t(item.bodyKey)}</span>
                </span>
              </li>
            ))}
          </ul>
        </div>
      </section>

      {/* ------------------------------------------------------ Featured products */}
      <section className="container-au py-20 lg:py-24">
        <SectionHeading
          eyebrow={t('home.featuredEyebrow')}
          title={t('home.featuredTitle')}
          subtitle={t('home.featuredSubtitle')}
          action={
            <Link
              to="/boutique"
              className="inline-flex items-center gap-2 text-[11px] uppercase tracking-[0.18em] text-amber transition-colors hover:text-gold"
            >
              {t('common.viewAll')}
              <FiArrowRight aria-hidden="true" className="rtl:rotate-180" />
            </Link>
          }
        />
        <ProductGrid
          className="mt-10"
          products={featured.data ?? []}
          loading={featured.isLoading}
          skeletonCount={3}
          columns={3}
          showRating
        />
      </section>

      {/* --------------------------------------------------------------- Heritage */}
      <section className="bg-sand/45 py-20 lg:py-28">
        <div ref={heritageRef} className="container-au reveal grid items-center gap-14 lg:grid-cols-2">
          <div className="relative">
            <div className="overflow-hidden rounded-[2rem] border border-sand-deep shadow-soft">
              <ProductImage vessel="set" hue={34} alt={t('home.heritageTitle')} />
            </div>
            <div
              className="absolute -bottom-6 -end-4 hidden h-28 w-28 rounded-full border border-gold/40 bg-cream/80 backdrop-blur-sm sm:flex sm:flex-col sm:items-center sm:justify-center"
              aria-hidden="true"
            >
              <span className="font-display text-xl text-gold-deep">Atlas</span>
              <span className="text-[8px] uppercase tracking-[0.2em] text-muted">Essaouira</span>
            </div>
          </div>

          <div>
            <p className="eyebrow">{t('home.heritageEyebrow')}</p>
            <h2 className="mt-4 font-display text-4xl leading-tight md:text-[2.75rem]">
              {t('home.heritageTitle')}
            </h2>
            <p className="mt-6 text-sm leading-relaxed text-muted">{t('home.heritageBody')}</p>
            <p className="mt-4 text-sm leading-relaxed text-muted">{t('home.heritageBody2')}</p>

            <div className="mt-8 flex flex-wrap gap-8">
              <Stat value="100%" label={t('home.trustPure')} />
              <Stat value="MAD" label={t('home.trustCoop')} />
              <Stat value="48 h" label={t('home.trustCold')} />
            </div>

            <Link to="/notre-histoire" className={`${buttonStyles('outline', 'md')} mt-9`}>
              {t('home.heritageCta')}
            </Link>
          </div>
        </div>
      </section>

      {/* ------------------------------------------------------------- Categories */}
      <section className="container-au py-20 lg:py-24">
        <SectionHeading
          align="center"
          eyebrow={t('home.categoriesEyebrow')}
          title={t('home.categoriesTitle')}
        />
        <div ref={categoriesRef} className="reveal mt-12 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
          {CATEGORY_TILES.map((tile) => (
            <Link
              key={tile.category}
              to={`/boutique?categorie=${tile.category}`}
              className="group relative overflow-hidden rounded-lg border border-line bg-white"
            >
              <div className="aspect-square overflow-hidden bg-sand">
                <ProductImage
                  vessel={tile.vessel}
                  hue={tile.hue}
                  showLabel={false}
                  className="transition-transform duration-700 ease-[cubic-bezier(.22,1,.36,1)] group-hover:scale-105 motion-reduce:group-hover:scale-100"
                />
              </div>
              <div className="absolute inset-x-0 bottom-0 bg-linear-to-t from-deep-brown/85 to-transparent p-5 pt-12">
                <p className="font-display text-lg text-cream">
                  {CATEGORY_LABELS[tile.category][locale]}
                </p>
                <p className="mt-0.5 flex items-center gap-2 text-[10px] uppercase tracking-[0.16em] text-gold">
                  {t('common.discover')}
                  <FiArrowRight aria-hidden="true" size={11} className="rtl:rotate-180" />
                </p>
              </div>
            </Link>
          ))}
        </div>
      </section>

      {/* ----------------------------------------------------------- Testimonials */}
      <section className="relative overflow-hidden bg-dark-brown py-20 lg:py-24">
        <div className="pattern-arches absolute inset-0 opacity-60" aria-hidden="true" />
        <div className="container-au relative">
          <p className="eyebrow text-center text-gold">{t('home.testimonialsEyebrow')}</p>
          <h2 className="mt-4 text-center font-display text-3xl text-cream md:text-4xl">
            {t('home.testimonialsTitle')}
          </h2>

          <div className="mt-12 flex snap-x snap-mandatory gap-5 overflow-x-auto pb-4 no-scrollbar">
            {(testimonials.data ?? []).map((item) => (
              <figure
                key={item.id}
                className="w-[min(22rem,85vw)] shrink-0 snap-center rounded-lg border border-white/10 bg-white/4 p-7"
              >
                <span aria-hidden="true" className="font-display text-4xl text-gold/50">
                  “
                </span>
                <blockquote className="mt-2 font-display text-lg leading-relaxed text-cream/90">
                  {item.quote}
                </blockquote>
                <figcaption className="mt-6 flex items-center gap-3 border-t border-white/10 pt-5">
                  <span className="flex h-9 w-9 items-center justify-center rounded-full bg-gold/20 text-xs font-semibold text-gold">
                    {item.initials}
                  </span>
                  <span>
                    <span className="block text-sm text-cream">{item.author}</span>
                    <span className="block text-[10px] uppercase tracking-[0.14em] text-cream/40">
                      {item.location}
                    </span>
                  </span>
                </figcaption>
              </figure>
            ))}
          </div>
        </div>
      </section>

      {/* ------------------------------------------------------------ Newsletter */}
      <section className="container-au py-20 lg:py-24">
        <div className="relative overflow-hidden rounded-[2rem] border border-sand-deep bg-linear-to-br from-sand via-cream to-sand/60 px-6 py-14 text-center sm:px-14">
          <div className="pattern-zellige absolute inset-0 opacity-50" aria-hidden="true" />
          <div className="relative mx-auto max-w-xl">
            <p className="eyebrow">{t('home.newsletterEyebrow')}</p>
            <h2 className="mt-4 font-display text-3xl md:text-4xl">{t('home.newsletterTitle')}</h2>
            <p className="mt-4 text-sm text-muted">{t('home.newsletterBody')}</p>
            <NewsletterForm className="mx-auto mt-8 max-w-md" />
          </div>
        </div>
      </section>
    </>
  )
}

function Stat({ value, label }: { value: string; label: string }) {
  return (
    <div>
      <p className="font-display text-2xl text-gold-deep">{value}</p>
      <p className="mt-1 text-[10px] uppercase tracking-[0.16em] text-muted">{label}</p>
    </div>
  )
}

export default Home
