import type { FaqEntry, Review, Testimonial } from '@/types'

export const testimonials: Testimonial[] = [
  {
    id: 't-1',
    quote:
      'AUROUS a redéfini mon rituel de beauté. La texture de l’huile ressemble à de la soie liquide et le parfum me transporte directement dans un coucher de soleil marocain.',
    author: 'Elena Vinci',
    location: 'Milan, Italie',
    initials: 'EV',
    rating: 5,
  },
  {
    id: 't-2',
    quote:
      'La texture est différente de tous les argans que j’ai essayés : elle absorbe instantanément et laisse un fini satiné. Un vrai chef-d’œuvre d’artisanat marocain.',
    author: 'Diana Laurent',
    location: 'Paris, France',
    initials: 'DL',
    rating: 5,
  },
  {
    id: 't-3',
    quote:
      'L’emballage à lui seul est un art. Mais l’intérieur ne cesse de me faire revenir : ma peau n’a jamais été aussi confortable.',
    author: 'Sofia K.',
    location: 'Genève, Suisse',
    initials: 'SK',
    rating: 5,
  },
  {
    id: 't-4',
    quote:
      'Enfin une huile qui ne pèse pas. Je l’utilise comme rituel du soir et je me réveille avec une peau transformée.',
    author: 'Marcus A.',
    location: 'Londres, Royaume-Uni',
    initials: 'MA',
    rating: 5,
  },
  {
    id: 't-5',
    quote:
      'Je commande depuis trois ans. La constance de la qualité et le soin apporté aux envois sont remarquables.',
    author: 'Amina Tazi',
    location: 'Casablanca, Maroc',
    initials: 'AT',
    rating: 5,
  },
]

export const reviews: Review[] = [
  {
    id: 'r-1',
    productId: 'p-001',
    productName: 'L’Or du Maroc — Argan Pur',
    author: 'Diana Laurent',
    initials: 'DL',
    rating: 5,
    title: 'Un fini satiné incomparable',
    body: 'La texture est différente de toutes les huiles d’argan que j’ai essayées. Elle absorbe instantanément et ne laisse aucun film gras.',
    date: '2025-02-02',
    verified: true,
  },
  {
    id: 'r-2',
    productId: 'p-001',
    productName: 'L’Or du Maroc — Argan Pur',
    author: 'Sofia K.',
    initials: 'SK',
    rating: 5,
    title: 'Le packaging est un art',
    body: 'L’emballage à lui seul est un art, mais ce qu’il y a à l’intérieur me fait revenir. Ma peau n’a jamais été aussi souple.',
    date: '2025-01-21',
    verified: true,
  },
  {
    id: 'r-3',
    productId: 'p-002',
    productName: 'Élixir Or Pur',
    author: 'Marcus A.',
    initials: 'MA',
    rating: 5,
    title: 'Léger et efficace',
    body: 'Enfin une huile qui ne pèse pas. Je l’utilise le soir et je me réveille avec le teint frais.',
    date: '2025-01-14',
    verified: true,
  },
  {
    id: 'r-4',
    productId: 'p-004',
    productName: 'Sérum Éclat Radiance',
    author: 'Amina Tazi',
    initials: 'AT',
    rating: 4,
    title: 'Belle lumière au réveil',
    body: 'Le grain de peau est visiblement affiné après trois semaines. Je retire une étoile pour le prix.',
    date: '2024-12-28',
    verified: true,
  },
  {
    id: 'r-5',
    productId: 'p-009',
    productName: 'Sérum Soie Liquide',
    author: 'Chloé Marchand',
    initials: 'CM',
    rating: 5,
    title: 'Adieu les frisottis',
    body: 'Deux gouttes suffisent pour des longueurs disciplinées toute la journée. Je ne pars plus en voyage sans.',
    date: '2024-12-05',
    verified: true,
  },
  {
    id: 'r-6',
    productId: 'p-011',
    productName: 'Le Trio du Souss',
    author: 'Hicham B.',
    initials: 'HB',
    rating: 5,
    title: 'Le cadeau parfait',
    body: 'Offert à ma mère, l’écrin en thuya a fait son effet. La gravure était impeccable.',
    date: '2024-11-17',
    verified: true,
  },
]

export const faqEntries: FaqEntry[] = [
  {
    group: 'Produits',
    question: 'Votre huile d’argan est-elle vraiment 100 % pure ?',
    answer:
      'Oui. L’Or du Maroc ne contient qu’un seul ingrédient : Argania Spinosa Kernel Oil. Aucun conservateur, aucun parfum, aucun colorant n’est ajouté.',
  },
  {
    group: 'Produits',
    question: 'Comment conserver mes huiles ?',
    answer:
      'À l’abri de la lumière et de la chaleur, bouchon bien refermé. Nos flacons ambrés protègent l’huile ; comptez douze mois après ouverture.',
  },
  {
    group: 'Produits',
    question: 'Vos produits conviennent-ils aux peaux sensibles ?',
    answer:
      'Nos huiles pures sont non parfumées et conviennent généralement bien. Nous recommandons toujours un test au pli du coude 24 h avant la première application.',
  },
  {
    group: 'Produits',
    question: 'Vos formules sont-elles véganes ?',
    answer:
      'Toutes nos formules sont véganes à l’exception du Baume de Nuit Atlas, qui contient de la cire d’abeille issue d’apiculteurs de l’Atlas.',
  },
  {
    group: 'Livraison',
    question: 'Livrez-vous à l’international ?',
    answer:
      'Oui, nous expédions vers plus de 50 pays avec des options express. Les délais varient de 2 à 8 jours ouvrés selon la destination.',
  },
  {
    group: 'Livraison',
    question: 'La livraison est-elle offerte ?',
    answer:
      'La livraison est offerte au Maroc dès 800 MAD d’achat. En dehors du Maroc, les frais sont calculés à l’étape de paiement.',
  },
  {
    group: 'Livraison',
    question: 'Puis-je retirer ma commande en boutique ?',
    answer:
      'Oui, le retrait est possible à notre boutique de Marrakech, Rue de la Liberté n° 42, Guéliz, sous 24 h après confirmation.',
  },
  {
    group: 'Commandes',
    question: 'Comment suivre ma commande ?',
    answer:
      'Un lien de suivi est envoyé dès l’expédition. Vous pouvez aussi saisir votre référence sur la page Suivi de commande.',
  },
  {
    group: 'Commandes',
    question: 'Quelle est votre politique de retour ?',
    answer:
      'Les retours sont gratuits sous 30 jours sur l’ensemble des collections, produits non entamés et emballage d’origine conservé.',
  },
  {
    group: 'Héritage',
    question: 'D’où vient exactement votre argan ?',
    answer:
      'De coopératives féminines de la région d’Essaouira, au cœur de la réserve de biosphère arganeraie classée par l’UNESCO.',
  },
  {
    group: 'Héritage',
    question: 'Proposez-vous des consultations rituelles ?',
    answer:
      'Oui, réservez une séance virtuelle privée avec notre experte en rituels pour construire une routine personnalisée.',
  },
  {
    group: 'Héritage',
    question: 'Travaillez-vous avec des revendeurs ?',
    answer:
      'Nous sélectionnons chaque année un nombre limité de partenaires. Écrivez-nous via le formulaire en choisissant le sujet « Vente en gros ».',
  },
]
