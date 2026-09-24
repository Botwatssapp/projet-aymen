import { useTranslation } from 'react-i18next'
import { LegalPage } from './LegalPage'
import type { LegalSection } from './LegalPage'

const SECTIONS: LegalSection[] = [
  {
    heading: 'Données que nous collectons',
    paragraphs: [
      'Nous collectons uniquement les informations nécessaires au traitement de vos commandes et à l’amélioration de votre expérience : identité, coordonnées de livraison et de facturation, historique d’achat et préférences de langue ou de devise.',
    ],
    bullets: [
      'Identité et coordonnées : nom, e-mail, téléphone, adresses.',
      'Données de commande : produits, montants, mode de livraison.',
      'Données techniques : type d’appareil, pages consultées, préférences enregistrées localement.',
    ],
  },
  {
    heading: 'Utilisation des données',
    paragraphs: [
      'Vos données servent à préparer et livrer vos commandes, à répondre à vos demandes, à prévenir la fraude et, si vous y consentez, à vous envoyer notre lettre mensuelle.',
      'Nous ne vendons jamais vos données à des tiers.',
    ],
  },
  {
    heading: 'Cookies et stockage local',
    paragraphs: [
      'Le panier, la liste de favoris, la langue et la devise sont conservés dans le stockage local de votre navigateur afin de retrouver votre session. Vous pouvez les effacer à tout moment depuis les réglages de votre navigateur.',
    ],
  },
  {
    heading: 'Partage avec des prestataires',
    paragraphs: [
      'Nous partageons le strict nécessaire avec nos transporteurs, notre prestataire de paiement et notre hébergeur, tous soumis à des obligations de confidentialité.',
    ],
  },
  {
    heading: 'Vos droits',
    paragraphs: [
      'Vous disposez d’un droit d’accès, de rectification, d’effacement, de limitation et de portabilité de vos données, ainsi que du droit de vous opposer à leur traitement.',
      'Pour exercer ces droits, écrivez-nous à confidentialite@aurous.ma. Nous répondons sous 30 jours.',
    ],
  },
  {
    heading: 'Conservation',
    paragraphs: [
      'Les données de commande sont conservées dix ans pour répondre à nos obligations comptables. Les données de compte sont supprimées trois ans après la dernière activité.',
    ],
  },
]

export function Privacy() {
  const { t } = useTranslation()
  return (
    <LegalPage
      title={t('pages.privacy')}
      intro="Cette politique explique quelles données AUROUS collecte, pourquoi, et comment vous gardez le contrôle."
      updatedAt="Dernière mise à jour : 1er février 2025"
      sections={SECTIONS}
    />
  )
}

export default Privacy
