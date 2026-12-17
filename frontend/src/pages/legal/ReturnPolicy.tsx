import { useQuery } from '@tanstack/react-query'
import { useTranslation } from 'react-i18next'
import { fetchStorefrontPolicies } from '@/api/storefrontPolicies'
import { USE_MOCKS } from '@/api/client'
import { LegalPage } from './LegalPage'
import type { LegalSection } from './LegalPage'

export function ReturnPolicy() {
  const { t } = useTranslation()
  const policiesQuery = useQuery({
    queryKey: ['storefront', 'policies'],
    queryFn: fetchStorefrontPolicies,
    enabled: !USE_MOCKS,
    staleTime: 60_000,
  })

  const operationalDays = policiesQuery.data?.returns.operational_window_days ?? 7
  const operationalDescription =
    policiesQuery.data?.returns.operational_window_description ??
    `Demande de retour via votre compte : ${operationalDays} jours calendaires après la livraison enregistrée.`

  const SECTIONS: LegalSection[] = [
    {
      heading: 'Fenêtre opérationnelle (compte client)',
      paragraphs: [operationalDescription],
    },
    {
      heading: 'Garantie commerciale et droits légaux',
      paragraphs: [
        'Les mentions « 30 jours » figurant historiquement sur certaines pages marketing relèvent d’une garantie commerciale distincte de la procédure de retour en ligne.',
        'Toute harmonisation définitive des textes publics requiert une validation juridique (statut : LEGAL_APPROVAL_REQUIRED). Cette page ne retire ni ne modifie vos droits statutaires applicables.',
      ],
    },
    {
      heading: 'Conditions',
      paragraphs: ['Pour être accepté, le retour doit respecter les conditions suivantes.'],
      bullets: [
        'Produit non entamé et non descellé.',
        'Emballage d’origine conservé, y compris l’écrin des coffrets.',
        'Référence de commande indiquée dans le colis.',
      ],
    },
    {
      heading: 'Comment procéder',
      paragraphs: [
        'Connectez-vous à votre compte client pour ouvrir une demande de retour couvrant la commande en totalité, ou écrivez-nous à retours@aurous.ma.',
      ],
    },
    {
      heading: 'Remboursement',
      paragraphs: [
        'Le remboursement intégral, lorsqu’il est éligible, intervient après réception, inspection et validation — sur le moyen de paiement d’origine.',
      ],
    },
  ]

  return (
    <LegalPage
      title={t('pages.returnPolicy')}
      intro="Retours AUROUS : procédure en ligne et garanties commerciales clairement distinguées."
      updatedAt="Dernière mise à jour technique : 16 décembre 2025"
      sections={SECTIONS}
    />
  )
}

export default ReturnPolicy