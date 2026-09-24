import { Link } from 'react-router-dom'
import { useTranslation } from 'react-i18next'
import { buttonStyles } from '@/components/ui/Button'
import { ProductImage } from '@/components/ui/ProductImage'
import { SectionHeading } from '@/components/ui/SectionHeading'

const MILESTONES = [
  {
    year: 'Origine',
    title: 'Un savoir-faire ancestral',
    body: '[À remplacer] Les gestes du pressage à froid transmis de génération en génération dans le Sud marocain.',
  },
  {
    year: '1998',
    title: 'Réserve UNESCO',
    body: 'L’arganeraie du Sud-Ouest marocain est classée réserve de biosphère par l’UNESCO.',
  },
  {
    year: 'Filière',
    title: 'Coopératives partenaires',
    body: '[À remplacer] Description de votre filière d’approvisionnement auprès des coopératives féminines.',
  },
  {
    year: 'AUROUS',
    title: 'La maison aujourd’hui',
    body: '[À remplacer] Positionnement actuel de la marque, marchés desservis et engagements.',
  },
]

const FIGURES = [
  { value: '100%', label: 'Huile d’argan pure (référence produit)' },
  { value: '48 h', label: 'Objectif : récolte → pressage (à confirmer)' },
  { value: '0', label: 'Additif dans nos huiles pures' },
  { value: '—', label: 'Pays livrés (à renseigner)' },
]

export function About() {
  const { t } = useTranslation()

  return (
    <div className="container-au py-12 lg:py-16">
      <header className="max-w-3xl">
        <p className="eyebrow">{t('pages.about')}</p>
        <h1 className="mt-4 font-display text-4xl md:text-5xl">
          L’essence du luxe marocain, sans compromis
        </h1>
        <p className="mt-5 text-base leading-relaxed text-muted">
          AUROUS est une maison de soin née entre la médina de Marrakech et les vergers d’Essaouira.
          Nous transformons l’huile d’argan en rituels contemporains, sans jamais trahir les gestes
          qui l’ont fait naître.
        </p>
      </header>

      <div className="mt-12 grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
        {FIGURES.map((figure) => (
          <div key={figure.label} className="rounded-lg border border-line bg-white p-6">
            <p className="font-display text-3xl text-gold-deep">{figure.value}</p>
            <p className="mt-2 text-xs uppercase tracking-[0.14em] text-muted">{figure.label}</p>
          </div>
        ))}
      </div>

      <section className="mt-20 grid items-center gap-14 lg:grid-cols-2">
        <div className="overflow-hidden rounded-[1.75rem] border border-line">
          <ProductImage vessel="bottle" hue={36} alt={t('pages.about')} />
        </div>
        <div>
          <SectionHeading eyebrow="Notre promesse" title="Un seul standard : le meilleur lot" />
          <p className="mt-5 text-sm leading-relaxed text-muted">
            Chaque récolte est différente. Plutôt que de lisser nos formules, nous préférons refuser
            un lot qui ne répond pas à nos critères de couleur, d’odeur et de fluidité.
          </p>
          <p className="mt-4 text-sm leading-relaxed text-muted">
            Ce choix limite nos volumes. Il garantit qu’un flacon AUROUS contient exactement ce que
            son étiquette annonce.
          </p>
          <Link to="/notre-histoire" className={`${buttonStyles('outline', 'md')} mt-8`}>
            {t('pages.ourStory')}
          </Link>
        </div>
      </section>

      <section className="mt-20">
        <SectionHeading align="center" eyebrow="Chronologie" title="Sept décennies de gestes" />
        <ol className="mt-12 grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
          {MILESTONES.map((milestone) => (
            <li key={milestone.year} className="border-t-2 border-gold/40 pt-5">
              <p className="font-display text-2xl text-gold-deep">{milestone.year}</p>
              <h3 className="mt-2 font-display text-lg">{milestone.title}</h3>
              <p className="mt-2 text-sm text-muted">{milestone.body}</p>
            </li>
          ))}
        </ol>
      </section>

      <section className="mt-20 rounded-[1.75rem] border border-sand-deep bg-sand/50 p-10 text-center">
        <h2 className="font-display text-3xl">{t('faq.stillQuestions')}</h2>
        <p className="mt-3 text-sm text-muted">{t('contact.eyebrow')}</p>
        <Link to="/contact" className={`${buttonStyles('primary', 'lg')} mt-7`}>
          {t('pages.contact')}
        </Link>
      </section>
    </div>
  )
}

export default About
