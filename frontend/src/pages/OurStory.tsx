import { Link } from 'react-router-dom'
import { useTranslation } from 'react-i18next'
import { FiArrowRight, FiFeather, FiHeart, FiSun } from 'react-icons/fi'
import { buttonStyles } from '@/components/ui/Button'
import { ProductImage } from '@/components/ui/ProductImage'
import { SectionHeading } from '@/components/ui/SectionHeading'
import { ArticleCover } from '@/components/features/ArticleCover'
import { useReveal } from '@/hooks/useUi'

const VALUES = [
  {
    icon: FiFeather,
    title: 'Pureté d’abord',
    body: 'Nous refusons tout ce qui dilue la puissance de l’arganier. Un seul ingrédient quand un seul suffit.',
  },
  {
    icon: FiHeart,
    title: 'Rituels équitables',
    body: 'Nos huiles proviennent de coopératives qui fixent leurs prix et réinvestissent dans leurs villages.',
  },
  {
    icon: FiSun,
    title: 'Sagesse ancestrale',
    body: 'Nous honorons les gestes transmis de génération en génération plutôt que de les industrialiser.',
  },
]

const CHAPTERS = [
  {
    eyebrow: 'Chapitre I',
    title: 'Notre approvisionnement : l’âme de l’Atlas',
    paragraphs: [
      'Au cœur du sud-ouest marocain, la réserve de biosphère arganeraie classée par l’UNESCO abrite des arbres qui ne poussent nulle part ailleurs sur terre.',
      'Nous collaborons directement avec des coopératives féminines qui maîtrisent l’extraction à froid, garantissant une qualité exceptionnelle tout en préservant les revenus de la communauté.',
    ],
  },
  {
    eyebrow: 'Chapitre II',
    title: 'L’art de l’argan',
    paragraphs: [
      'L’huile d’argan est un paradoxe : il faut une extraordinaire patience pour produire quelques gouttes, et pourtant le geste reste d’une simplicité désarmante.',
      'Chaque lot est tracé de la récolte au flacon, contrôlé à l’œil, au nez et au laboratoire avant de rejoindre nos ateliers de Marrakech.',
    ],
  },
]

export function OurStory() {
  const { t } = useTranslation()
  const chaptersRef = useReveal<HTMLDivElement>()

  return (
    <>
      {/* Hero */}
      <section className="relative overflow-hidden bg-deep-brown py-24 lg:py-32">
        <div className="absolute inset-0">
          <ArticleCover hue={26} />
        </div>
        <div className="absolute inset-0 bg-deep-brown/55" aria-hidden="true" />
        <div className="container-au relative text-center">
          <p className="eyebrow text-gold">{t('home.heritageEyebrow')}</p>
          <h1 className="mx-auto mt-5 max-w-3xl font-display text-[clamp(2.4rem,6vw,4.2rem)] leading-tight text-cream">
            Un héritage de lumière
          </h1>
          <p className="mx-auto mt-6 max-w-xl text-sm text-cream/70">
            {t('home.heroSubtitle')}
          </p>
        </div>
      </section>

      {/* Chapters */}
      <div ref={chaptersRef} className="reveal">
        {CHAPTERS.map((chapter, index) => (
          <section key={chapter.title} className={index % 2 === 0 ? 'py-20' : 'bg-sand/45 py-20'}>
            <div
              className={`container-au grid items-center gap-14 lg:grid-cols-2 ${
                index % 2 === 1 ? 'lg:[&>*:first-child]:order-2' : ''
              }`}
            >
              <div className="overflow-hidden rounded-[1.75rem] border border-line shadow-soft">
                <ProductImage vessel={index === 0 ? 'jar' : 'dropper'} hue={index === 0 ? 28 : 40} />
              </div>
              <div>
                <p className="eyebrow">{chapter.eyebrow}</p>
                <h2 className="mt-4 font-display text-3xl leading-tight md:text-4xl">
                  {chapter.title}
                </h2>
                {chapter.paragraphs.map((paragraph) => (
                  <p key={paragraph} className="mt-5 text-sm leading-relaxed text-muted">
                    {paragraph}
                  </p>
                ))}
                <Link
                  to="/boutique"
                  className="mt-7 inline-flex items-center gap-2 text-[11px] uppercase tracking-[0.18em] text-amber transition-colors hover:text-gold"
                >
                  {t('common.discover')}
                  <FiArrowRight aria-hidden="true" className="rtl:rotate-180" />
                </Link>
              </div>
            </div>
          </section>
        ))}
      </div>

      {/* Values */}
      <section className="container-au py-20">
        <SectionHeading
          align="center"
          eyebrow="Héritage culturel"
          title="Des valeurs inscrites dans la tradition"
        />
        <div className="mt-12 grid gap-6 md:grid-cols-3">
          {VALUES.map((value) => (
            <article
              key={value.title}
              className="rounded-lg border border-line border-s-2 border-s-gold bg-white p-7"
            >
              <span className="flex h-11 w-11 items-center justify-center rounded-full bg-sand text-gold-deep">
                <value.icon size={18} aria-hidden="true" />
              </span>
              <h3 className="mt-5 font-display text-xl">{value.title}</h3>
              <p className="mt-3 text-sm leading-relaxed text-muted">{value.body}</p>
            </article>
          ))}
        </div>
      </section>

      {/* Ritual invitation */}
      <section className="bg-dark-brown py-20">
        <div className="container-au grid items-center gap-12 lg:grid-cols-[1fr_1fr]">
          <div>
            <p className="eyebrow text-gold">Expérience</p>
            <h2 className="mt-4 font-display text-4xl text-cream">Nos rituels</h2>
            <p className="mt-5 max-w-md text-sm leading-relaxed text-cream/65">
              Découvrez la séquence curatée du soin de soi, du rituel de hammam en quatre étapes au
              massage nocturne à l’or liquide.
            </p>
            <Link to="/nos-rituels" className={`${buttonStyles('primary', 'lg')} mt-8`}>
              Voir les rituels
            </Link>
          </div>
          <div className="overflow-hidden rounded-[1.75rem] border border-white/10">
            <ProductImage vessel="set" hue={36} />
          </div>
        </div>
      </section>
    </>
  )
}

export default OurStory
