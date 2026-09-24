import { useTranslation } from 'react-i18next'
import { Breadcrumb } from '@/components/ui/Breadcrumb'
import { slugify } from '@/lib/utils'

export interface LegalSection {
  heading: string
  paragraphs: string[]
  bullets?: string[]
}

interface LegalPageProps {
  title: string
  intro: string
  updatedAt: string
  sections: LegalSection[]
}

export function LegalPage({ title, intro, updatedAt, sections }: LegalPageProps) {
  const { t } = useTranslation()

  return (
    <div className="container-au py-10 lg:py-14">
      <Breadcrumb items={[{ label: t('brand.name'), to: '/' }, { label: title }]} />

      <div className="mt-8 grid gap-12 lg:grid-cols-[220px_1fr]">
        <nav aria-label={title} className="hidden lg:block">
          <p className="mb-4 text-[10px] font-semibold uppercase tracking-[0.18em] text-amber">
            {title}
          </p>
          <ul className="space-y-2.5 border-s border-line ps-4">
            {sections.map((section) => (
              <li key={section.heading}>
                <a
                  href={`#${slugify(section.heading)}`}
                  className="text-sm text-muted transition-colors hover:text-amber"
                >
                  {section.heading}
                </a>
              </li>
            ))}
          </ul>
        </nav>

        <article className="max-w-3xl">
          <h1 className="font-display text-4xl md:text-5xl">{title}</h1>
          <p className="mt-4 text-sm leading-relaxed text-muted">{intro}</p>
          <p className="mt-3 text-[10px] uppercase tracking-[0.16em] text-muted">{updatedAt}</p>

          <div className="mt-10 space-y-10">
            {sections.map((section) => (
              <section key={section.heading} id={slugify(section.heading)}>
                <h2 className="font-display text-2xl">{section.heading}</h2>
                <div className="mt-3 space-y-3.5">
                  {section.paragraphs.map((paragraph, index) => (
                    <p key={index} className="text-sm leading-loose text-muted">
                      {paragraph}
                    </p>
                  ))}
                </div>
                {section.bullets && (
                  <ul className="mt-4 space-y-2 border-s-2 border-gold/30 ps-5">
                    {section.bullets.map((bullet) => (
                      <li key={bullet} className="text-sm leading-relaxed text-muted">
                        {bullet}
                      </li>
                    ))}
                  </ul>
                )}
              </section>
            ))}
          </div>
        </article>
      </div>
    </div>
  )
}

export default LegalPage
