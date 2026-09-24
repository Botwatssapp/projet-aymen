import { useTranslation } from 'react-i18next'
import { LegalPage } from './LegalPage'
import type { LegalSection } from './LegalPage'

const SECTIONS: LegalSection[] = [
  {
    heading: 'Délai de rétractation',
    paragraphs: [
      'Vous disposez de 30 jours à compter de la réception pour nous retourner un produit qui ne vous convient pas.',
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
      'Écrivez-nous à retours@aurous.ma en précisant votre référence. Nous vous transmettons une étiquette prépayée pour les retours depuis le Maroc, l’Europe et l’Amérique du Nord.',
    ],
  },
  {
    heading: 'Remboursement',
    paragraphs: [
      'Le remboursement est effectué sur le moyen de paiement d’origine dans les 5 à 10 jours ouvrés suivant la réception et le contrôle du colis.',
      'Les frais de port initiaux sont remboursés en cas de produit endommagé ou d’erreur de notre part.',
    ],
  },
  {
    heading: 'Produit endommagé',
    paragraphs: [
      'Si votre colis arrive abîmé, envoyez-nous une photo dans les 48 heures : nous réexpédions immédiatement, sans retour préalable.',
    ],
  },
  {
    heading: 'Échanges',
    paragraphs: [
      'Nous procédons par remboursement puis nouvelle commande, afin de vous garantir la disponibilité du format souhaité.',
    ],
  },
]

export function ReturnPolicy() {
  const { t } = useTranslation()
  return (
    <LegalPage
      title={t('pages.returnPolicy')}
      intro="Un retour simple, gratuit sous 30 jours, sur l’ensemble des collections."
      updatedAt="Dernière mise à jour : 1er février 2025"
      sections={SECTIONS}
    />
  )
}

export default ReturnPolicy
