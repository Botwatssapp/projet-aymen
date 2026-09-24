import { Link } from 'react-router-dom'
import { useForm } from 'react-hook-form'
import { useTranslation } from 'react-i18next'
import { FiClock, FiInstagram, FiMail, FiMapPin, FiYoutube } from 'react-icons/fi'
import { Button } from '@/components/ui/Button'
import { Input, Textarea } from '@/components/ui/Input'
import { Select } from '@/components/ui/Select'
import { ArticleCover } from '@/components/features/ArticleCover'
import { useContactMutation } from '@/hooks/useContent'
import { faqEntries } from '@/data/testimonials'

interface ContactForm {
  fullName: string
  email: string
  subject: string
  message: string
}

const SUBJECTS = [
  'Conseil rituel',
  'Suivi de commande',
  'Vente en gros',
  'Presse & partenariats',
  'Autre demande',
]

export function Contact() {
  const { t } = useTranslation()
  const mutation = useContactMutation()

  const {
    register,
    handleSubmit,
    reset,
    formState: { errors },
  } = useForm<ContactForm>({ mode: 'onTouched', defaultValues: { subject: SUBJECTS[0] } })

  const onSubmit = handleSubmit((values) => {
    mutation.mutate(values, { onSuccess: () => reset() })
  })

  const highlights = faqEntries.slice(0, 3)

  return (
    <>
      {/* Hero */}
      <section className="relative overflow-hidden py-20">
        <div className="absolute inset-0 opacity-30">
          <ArticleCover hue={34} />
        </div>
        <div className="container-au relative text-center">
          <p className="eyebrow">{t('contact.eyebrow')}</p>
          <h1 className="mt-4 font-display text-[clamp(2.2rem,6vw,3.6rem)]">{t('contact.title')}</h1>
        </div>
      </section>

      <div className="container-au grid gap-8 pb-20 lg:grid-cols-[1.4fr_1fr]">
        {/* Form */}
        <div className="rounded-lg border border-line bg-white p-7 sm:p-9">
          <h2 className="font-display text-2xl text-gold-deep">{t('contact.formTitle')}</h2>

          <form onSubmit={onSubmit} noValidate className="mt-7 space-y-7">
            <div className="grid gap-7 sm:grid-cols-2">
              <Input
                label={t('common.firstName')}
                error={errors.fullName && t('common.required')}
                {...register('fullName', { required: true })}
              />
              <Input
                label={t('common.email')}
                type="email"
                error={errors.email && t('common.required')}
                {...register('email', { required: true, pattern: /.+@.+\..+/ })}
              />
            </div>

            <Select
              label={t('contact.subject')}
              options={SUBJECTS.map((subject) => ({ value: subject, label: subject }))}
              {...register('subject')}
            />

            <Textarea
              label={t('contact.message')}
              error={errors.message && t('common.required')}
              {...register('message', { required: true, minLength: 10 })}
            />

            {mutation.isSuccess && (
              <p role="status" className="text-sm text-success">
                {t('contact.sent')}
              </p>
            )}

            <Button type="submit" size="lg" loading={mutation.isPending}>
              {t('contact.send')}
            </Button>
          </form>
        </div>

        {/* Boutique info */}
        <aside className="space-y-5">
          <div className="rounded-lg border border-sand-deep bg-sand/60 p-7">
            <h2 className="font-display text-xl text-gold-deep">{t('contact.boutiqueTitle')}</h2>

            <div className="mt-6 flex gap-3.5">
              <FiMapPin aria-hidden="true" className="mt-0.5 shrink-0 text-gold" />
              <address className="text-sm not-italic text-muted">
                <span className="block text-dark-brown">Flagship Marrakech</span>
                Rue de la Liberté, n° 42
                <br />
                Guéliz, Marrakech 40020
              </address>
            </div>

            <div className="mt-5 flex gap-3.5">
              <FiClock aria-hidden="true" className="mt-0.5 shrink-0 text-gold" />
              <p className="text-sm text-muted">
                <span className="block text-dark-brown">{t('contact.hours')}</span>
                {t('contact.hoursValue')}
                <br />
                {t('contact.hoursSunday')}
              </p>
            </div>

            <div className="mt-5 flex gap-3.5">
              <FiMail aria-hidden="true" className="mt-0.5 shrink-0 text-gold" />
              <a href="mailto:bonjour@aurous.ma" className="text-sm text-muted hover:text-amber">
                bonjour@aurous.ma
              </a>
            </div>

            <div className="mt-6 aspect-video overflow-hidden rounded-md">
              <ArticleCover hue={28} label="Marrakech" />
            </div>
          </div>

          <div className="rounded-lg border border-line bg-white p-6 text-center">
            <p className="text-[10px] uppercase tracking-[0.2em] text-muted">
              {t('contact.follow')}
            </p>
            <div className="mt-4 flex justify-center gap-3">
              <a
                href="https://instagram.com"
                target="_blank"
                rel="noreferrer"
                aria-label="Instagram"
                className="flex h-10 w-10 items-center justify-center rounded-full border border-line text-muted transition-colors hover:border-gold hover:text-gold-deep"
              >
                <FiInstagram size={16} />
              </a>
              <a
                href="https://youtube.com"
                target="_blank"
                rel="noreferrer"
                aria-label="YouTube"
                className="flex h-10 w-10 items-center justify-center rounded-full border border-line text-muted transition-colors hover:border-gold hover:text-gold-deep"
              >
                <FiYoutube size={16} />
              </a>
              <a
                href="mailto:bonjour@aurous.ma"
                aria-label="Email"
                className="flex h-10 w-10 items-center justify-center rounded-full border border-line text-muted transition-colors hover:border-gold hover:text-gold-deep"
              >
                <FiMail size={16} />
              </a>
            </div>
          </div>
        </aside>
      </div>

      {/* Common enquiries */}
      <section className="bg-sand/50 py-20">
        <div className="container-au">
          <h2 className="text-center font-display text-3xl">{t('contact.commonTitle')}</h2>
          <div className="rule-gold mx-auto mt-5 w-20" />

          <div className="mt-10 grid gap-5 md:grid-cols-3">
            {highlights.map((entry) => (
              <article
                key={entry.question}
                className="rounded-lg border border-line border-s-2 border-s-gold bg-white p-6"
              >
                <h3 className="font-display text-lg text-amber">{entry.question}</h3>
                <p className="mt-2.5 text-sm leading-relaxed text-muted">{entry.answer}</p>
              </article>
            ))}
          </div>

          <p className="mt-10 text-center">
            <Link
              to="/faq"
              className="text-[11px] uppercase tracking-[0.18em] text-amber transition-colors hover:text-gold"
            >
              {t('contact.allFaq')} →
            </Link>
          </p>
        </div>
      </section>
    </>
  )
}

export default Contact
