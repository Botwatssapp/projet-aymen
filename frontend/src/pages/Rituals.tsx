import { Link } from 'react-router-dom'
import { useTranslation } from 'react-i18next'
import { buttonStyles } from '@/components/ui/Button'
import { ProductGrid } from '@/components/features/ProductGrid'
import { ProductImage } from '@/components/ui/ProductImage'
import { SectionHeading } from '@/components/ui/SectionHeading'
import { useFeaturedProducts } from '@/hooks/useProducts'
import type { VesselKind } from '@/types'

interface RitualStep {
  index: string
  title: string
  duration: string
  body: string
  vessel: VesselKind
  hue: number
}

const HAMMAM: RitualStep[] = [
  {
    index: '01',
    title: 'Préparer la chaleur',
    duration: '10 min',
    body: 'Installez-vous dans une pièce chaude et humide. Laissez la vapeur assouplir la peau avant tout geste.',
    vessel: 'soap',
    hue: 22,
  },
  {
    index: '02',
    title: 'Le savon noir',
    duration: '10 min',
    body: 'Appliquez le Savon Noir Beldi en couche généreuse, puis laissez reposer sans frotter.',
    vessel: 'jar',
    hue: 26,
  },
  {
    index: '03',
    title: 'Le gant kessa',
    duration: '5 min',
    body: 'Gommez en mouvements fermes et réguliers, des chevilles vers le cœur, puis rincez à l’eau tiède.',
    vessel: 'tube',
    hue: 30,
  },
  {
    index: '04',
    title: 'L’or liquide',
    duration: '5 min',
    body: 'Sur peau encore humide, massez le Nectar Corps Radiance jusqu’à absorption complète.',
    vessel: 'bottle',
    hue: 40,
  },
]

const EVENING: RitualStep[] = [
  {
    index: '01',
    title: 'Démaquiller à l’huile',
    duration: '2 min',
    body: 'Faites fondre le maquillage du bout des doigts, sans jamais tirer sur la peau.',
    vessel: 'dropper',
    hue: 38,
  },
  {
    index: '02',
    title: 'Masser le visage',
    duration: '3 min',
    body: 'Trois gouttes de L’Or du Maroc, par pressions lentes du centre vers les tempes.',
    vessel: 'dropper',
    hue: 44,
  },
  {
    index: '03',
    title: 'Sceller au baume',
    duration: '1 min',
    body: 'Une noisette de Baume de Nuit Atlas pour conserver le confort jusqu’au matin.',
    vessel: 'jar',
    hue: 30,
  },
]

export function Rituals() {
  const { t } = useTranslation()
  const featured = useFeaturedProducts(4)

  return (
    <>
      <section className="relative overflow-hidden bg-deep-brown py-20 lg:py-28">
        <div className="pattern-zellige absolute inset-0 opacity-35" aria-hidden="true" />
        <div className="container-au relative max-w-2xl">
          <p className="eyebrow text-gold">{t('home.categoriesEyebrow')}</p>
          <h1 className="mt-5 font-display text-[clamp(2.4rem,6vw,3.8rem)] leading-tight text-cream">
            {t('nav.rituals')}
          </h1>
          <p className="mt-6 text-sm leading-relaxed text-cream/70">
            Deux séquences héritées du Maroc, adaptées au rythme contemporain. Prenez le temps :
            c’est la seule règle.
          </p>
        </div>
      </section>

      <section className="container-au py-20">
        <SectionHeading
          eyebrow="Rituel hebdomadaire"
          title="Le hammam en quatre temps"
          subtitle="Comptez trente minutes, une fois par semaine."
        />
        <div className="mt-10 grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
          {HAMMAM.map((step) => (
            <RitualCard key={step.index} step={step} />
          ))}
        </div>
      </section>

      <section className="bg-sand/45 py-20">
        <div className="container-au">
          <SectionHeading
            eyebrow="Rituel quotidien"
            title="Le soir, en trois gestes"
            subtitle="Six minutes suffisent pour transformer un geste d’hygiène en rituel."
          />
          <div className="mt-10 grid gap-6 md:grid-cols-3">
            {EVENING.map((step) => (
              <RitualCard key={step.index} step={step} />
            ))}
          </div>
        </div>
      </section>

      <section className="container-au py-20">
        <SectionHeading
          eyebrow={t('product.relatedEyebrow')}
          title={t('product.relatedTitle')}
          action={
            <Link to="/boutique" className={buttonStyles('outline', 'sm')}>
              {t('common.viewAll')}
            </Link>
          }
        />
        <ProductGrid
          className="mt-10"
          products={featured.data ?? []}
          loading={featured.isLoading}
          skeletonCount={4}
          columns={4}
        />
      </section>
    </>
  )
}

function RitualCard({ step }: { step: RitualStep }) {
  return (
    <article className="overflow-hidden rounded-lg border border-line bg-white">
      <div className="aspect-4/3 bg-sand">
        <ProductImage vessel={step.vessel} hue={step.hue} showLabel={false} />
      </div>
      <div className="p-6">
        <div className="flex items-center justify-between">
          <span className="font-display text-2xl text-gold">{step.index}</span>
          <span className="text-[10px] uppercase tracking-[0.16em] text-muted">{step.duration}</span>
        </div>
        <h3 className="mt-3 font-display text-lg">{step.title}</h3>
        <p className="mt-2 text-sm leading-relaxed text-muted">{step.body}</p>
      </div>
    </article>
  )
}

export default Rituals
