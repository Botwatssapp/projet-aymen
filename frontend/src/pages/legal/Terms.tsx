import { useTranslation } from 'react-i18next'
import { LegalPage } from './LegalPage'
import type { LegalSection } from './LegalPage'

const SECTIONS: LegalSection[] = [
  {
    heading: 'Objet',
    paragraphs: [
      'Les présentes conditions régissent la vente des produits AUROUS sur notre boutique en ligne. Toute commande implique leur acceptation sans réserve.',
    ],
  },
  {
    heading: 'Produits et disponibilité',
    paragraphs: [
      'Nos produits sont des cosmétiques d’origine naturelle. Les visuels sont indicatifs : la couleur d’une huile pressée à froid varie légèrement d’une récolte à l’autre.',
      'Les offres sont valables dans la limite des stocks disponibles. En cas d’indisponibilité après commande, vous êtes remboursé intégralement.',
    ],
  },
  {
    heading: 'Prix et paiement',
    paragraphs: [
      'Les prix sont affichés en dirhams marocains, euros ou dollars selon la devise sélectionnée. Les conversions sont indicatives ; le montant final est débité dans la devise de facturation.',
      'Le paiement s’effectue par carte bancaire, virement ou paiement à la livraison lorsque cette option est proposée.',
    ],
  },
  {
    heading: 'Commandes',
    paragraphs: [
      'La commande est confirmée dès réception de l’e-mail de confirmation contenant votre référence. Nous nous réservons le droit d’annuler toute commande manifestement frauduleuse.',
    ],
  },
  {
    heading: 'Responsabilité',
    paragraphs: [
      'Nos produits sont destinés à un usage cosmétique externe. Respectez les précautions d’emploi indiquées sur l’emballage et réalisez un test au pli du coude avant la première utilisation.',
    ],
  },
  {
    heading: 'Droit applicable',
    paragraphs: [
      'Les présentes conditions sont soumises au droit marocain. En cas de litige, une solution amiable sera recherchée avant toute action judiciaire.',
    ],
  },
]

export function Terms() {
  const { t } = useTranslation()
  return (
    <LegalPage
      title={t('pages.terms')}
      intro="Les règles qui encadrent vos commandes, nos engagements et vos recours."
      updatedAt="Dernière mise à jour : 1er février 2025"
      sections={SECTIONS}
    />
  )
}

export default Terms
