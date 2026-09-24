import { useTranslation } from 'react-i18next'
import { LegalPage } from './LegalPage'
import type { LegalSection } from './LegalPage'

const SECTIONS: LegalSection[] = [
  {
    heading: 'Délais de préparation',
    paragraphs: [
      'Chaque commande est préparée à la main dans notre atelier de Marrakech sous 24 à 48 heures ouvrées. Les coffrets gravés demandent un jour supplémentaire.',
    ],
  },
  {
    heading: 'Zones et délais de livraison',
    paragraphs: ['Les délais courent à partir de l’expédition, hors week-ends et jours fériés.'],
    bullets: [
      'Maroc — 2 à 4 jours ouvrés, livraison offerte dès 800 MAD.',
      'Europe — 4 à 7 jours ouvrés.',
      'Amérique du Nord — 5 à 9 jours ouvrés.',
      'Reste du monde — 7 à 12 jours ouvrés.',
    ],
  },
  {
    heading: 'Frais de port',
    paragraphs: [
      'Les frais sont calculés à l’étape de paiement selon la destination et le poids. La livraison standard au Maroc est de 49 MAD et devient gratuite à partir de 800 MAD d’achat.',
    ],
  },
  {
    heading: 'Suivi',
    paragraphs: [
      'Un numéro de suivi vous est envoyé dès la remise au transporteur. Vous pouvez également saisir votre référence sur la page Suivi de commande.',
    ],
  },
  {
    heading: 'Douanes et taxes',
    paragraphs: [
      'Pour les livraisons hors du Maroc, des droits de douane ou taxes locales peuvent s’appliquer. Ils restent à la charge du destinataire.',
    ],
  },
  {
    heading: 'Retrait en boutique',
    paragraphs: [
      'Le retrait est possible à la boutique de Guéliz, Marrakech, sous 24 heures après confirmation de commande, du lundi au samedi de 10 h à 20 h.',
    ],
  },
]

export function ShippingPolicy() {
  const { t } = useTranslation()
  return (
    <LegalPage
      title={t('pages.shippingPolicy')}
      intro="Tout ce qu’il faut savoir sur la préparation, l’expédition et le suivi de votre rituel."
      updatedAt="Dernière mise à jour : 1er février 2025"
      sections={SECTIONS}
    />
  )
}

export default ShippingPolicy
