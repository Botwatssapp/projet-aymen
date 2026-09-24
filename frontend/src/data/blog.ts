import type { BlogPost } from '@/types'

export const blogCategories = [
  'Tous les récits',
  'Soins',
  'Rituels',
  'Héritage marocain',
  'Vie organique',
]

export const blogPosts: BlogPost[] = [
  {
    slug: 'alchimie-argan-voyage-dans-le-temps',
    title: 'L’alchimie de l’argan : un voyage dans le temps',
    excerpt:
      'Découvrez les secrets vieux de plusieurs siècles des femmes berbères et le procédé d’extraction qui donne naissance au botanique le plus convoité au monde.',
    category: 'Héritage marocain',
    readingTime: 8,
    date: '2025-02-14',
    author: 'Salma Benkirane',
    authorRole: 'Directrice éditoriale',
    hue: 30,
    featured: true,
    tags: ['argan', 'héritage', 'coopératives'],
    content: [
      {
        paragraphs: [
          'Il existe au sud-ouest du Maroc une forêt qui ne pousse nulle part ailleurs sur terre. L’arganeraie s’étend sur près de huit cent mille hectares entre Essaouira, Agadir et Taroudant, et l’UNESCO l’a classée réserve de biosphère dès 1998.',
          'C’est là que tout commence : dans l’ombre clairsemée d’arbres noueux capables de vivre deux siècles, et de patienter des années sans une goutte de pluie.',
        ],
      },
      {
        heading: 'Le geste transmis',
        paragraphs: [
          'La récolte débute en juin. Les fruits tombés sont ramassés à la main, séchés au soleil, puis dépulpés. Vient ensuite le concassage : deux pierres, un poignet, et un savoir-faire qu’aucune machine n’a su remplacer sans abîmer l’amandon.',
          'Une femme expérimentée concasse environ deux kilos d’amandons par jour. Il en faut trente pour obtenir un seul litre d’huile cosmétique.',
        ],
      },
      {
        heading: 'Pourquoi le froid change tout',
        paragraphs: [
          'La pression à froid maintient la température sous les 60 °C. Cette contrainte réduit le rendement mais préserve la vitamine E, les stérols et le profil aromatique délicat de l’amandon.',
          'À l’inverse, une extraction par solvant ou à chaud produit davantage d’huile, plus neutre, mais appauvrie. Chez AUROUS, nous avons choisi le rendement le plus faible et la qualité la plus haute.',
        ],
      },
      {
        heading: 'Un modèle coopératif',
        paragraphs: [
          'Nos partenaires sont des coopératives féminines : elles fixent leurs prix, gèrent leurs stocks et réinvestissent une part des bénéfices dans l’alphabétisation et la scolarisation.',
          'Acheter un flacon d’argan, c’est financer directement ce cercle vertueux. C’est aussi ce qui donne à l’huile sa valeur réelle.',
        ],
      },
    ],
  },
  {
    slug: 'rituel-nuit-7-etapes',
    title: 'Le rituel du soir en 7 étapes pour une peau lumineuse',
    excerpt:
      'Maîtrisez l’art du massage facial à l’huile d’argan pure pour un moment de calme profond et un réveil éclatant.',
    category: 'Rituels',
    readingTime: 5,
    date: '2025-01-28',
    author: 'Nadia El Amrani',
    authorRole: 'Experte rituels',
    hue: 38,
    featured: false,
    tags: ['rituel', 'massage', 'soir'],
    content: [
      {
        paragraphs: [
          'Le soir, la peau n’a plus rien à affronter. C’est le moment idéal pour ralentir et transformer un geste d’hygiène en véritable rituel.',
        ],
      },
      {
        heading: 'Les sept étapes',
        paragraphs: [
          '1. Démaquiller à l’huile, en insistant sur le contour des yeux du bout des doigts.',
          '2. Nettoyer une seconde fois avec un savon doux et une eau tiède, jamais chaude.',
          '3. Vaporiser une eau florale de rose de la vallée du Dadès et laisser la peau humide.',
          '4. Déposer trois gouttes de L’Or du Maroc dans le creux des paumes et les réchauffer.',
          '5. Masser par pressions lentes, du centre du visage vers les tempes, pendant deux minutes.',
          '6. Remonter le long de la mâchoire puis descendre vers les clavicules.',
          '7. Sceller avec une noisette de Baume de Nuit Atlas et respirer trois fois profondément.',
        ],
      },
      {
        heading: 'Le détail qui change tout',
        paragraphs: [
          'Appliquez toujours l’huile sur peau légèrement humide : l’eau reste emprisonnée sous le film lipidique et le confort dure toute la nuit.',
        ],
      },
    ],
  },
  {
    slug: 'secrets-du-hammam-savon-beldi',
    title: 'Secrets de hammam : la puissance du savon beldi',
    excerpt:
      'Comprendre la signification historique du hammam marocain et le rôle du savon noir dans le rituel de purification.',
    category: 'Rituels',
    readingTime: 6,
    date: '2025-01-09',
    author: 'Youssef Idrissi',
    authorRole: 'Historien des rituels',
    hue: 24,
    featured: false,
    tags: ['hammam', 'savon noir', 'tradition'],
    content: [
      {
        paragraphs: [
          'Le hammam n’est pas seulement un lieu de propreté. C’est un espace social, un temps suspendu, souvent hebdomadaire, où l’on prend soin de soi et des autres.',
        ],
      },
      {
        heading: 'Trois salles, trois températures',
        paragraphs: [
          'On progresse du tiède au très chaud. La chaleur humide assouplit la peau et prépare le gommage. On ne se précipite jamais : chaque salle demande au moins dix minutes.',
        ],
      },
      {
        heading: 'Le savon noir puis le kessa',
        paragraphs: [
          'Le savon beldi, fait d’olives noires macérées dans la potasse, s’applique en couche généreuse et repose cinq à dix minutes.',
          'Le gant kessa prend ensuite le relais, en mouvements fermes et réguliers. La peau ressort lisse, prête à recevoir l’huile d’argan.',
        ],
      },
    ],
  },
  {
    slug: 'pourquoi-la-pression-a-froid-compte',
    title: 'Pourquoi la pression à froid compte vraiment',
    excerpt:
      'Plongée dans les températures d’extraction et l’effet de la chaleur sur les antioxydants naturels de vos soins.',
    category: 'Soins',
    readingTime: 4,
    date: '2024-12-18',
    author: 'Dr. Leïla Ouazzani',
    authorRole: 'Formulatrice cosmétique',
    hue: 44,
    featured: false,
    tags: ['formulation', 'qualité'],
    content: [
      {
        paragraphs: [
          'Sur une étiquette, « huile d’argan » peut désigner deux produits très différents. Tout dépend de la façon dont l’amandon a été pressé.',
        ],
      },
      {
        heading: 'La limite des 60 °C',
        paragraphs: [
          'Au-delà de cette température, les tocophérols et les composés aromatiques se dégradent progressivement. L’huile devient plus claire, plus neutre, et perd une partie de sa richesse naturelle.',
        ],
      },
      {
        heading: 'Comment reconnaître une bonne huile',
        paragraphs: [
          'Une huile cosmétique de qualité est jaune pâle, légèrement noisetée, fluide, et pénètre sans laisser de film collant. Elle se conserve à l’abri de la lumière, idéalement dans un flacon ambré.',
        ],
      },
    ],
  },
  {
    slug: 'arganeraie-un-rempart-contre-le-desert',
    title: 'L’arganeraie, un rempart vivant contre le désert',
    excerpt:
      'Comment une forêt millénaire freine l’avancée du Sahara et fait vivre plus de deux millions de personnes.',
    category: 'Vie organique',
    readingTime: 7,
    date: '2024-11-30',
    author: 'Salma Benkirane',
    authorRole: 'Directrice éditoriale',
    hue: 100,
    featured: false,
    tags: ['écologie', 'arganeraie'],
    content: [
      {
        paragraphs: [
          'Les racines de l’arganier descendent parfois à plus de trente mètres. Elles stabilisent les sols, retiennent l’eau et créent un microclimat sous leur couronne.',
        ],
      },
      {
        heading: 'Une économie entière',
        paragraphs: [
          'Plus de deux millions de personnes vivent directement ou indirectement de l’arganeraie : récolte, concassage, pressage, commerce, tourisme.',
        ],
      },
      {
        heading: 'Ce que nous finançons',
        paragraphs: [
          'Une part de chaque vente finance la replantation de jeunes arganiers et l’entretien des clôtures qui protègent les pousses du pâturage.',
        ],
      },
    ],
  },
  {
    slug: 'construire-sa-routine-selon-sa-peau',
    title: 'Construire sa routine argan selon son type de peau',
    excerpt:
      'Peau sèche, mixte, sensible ou mature : le bon dosage, le bon moment, la bonne texture.',
    category: 'Soins',
    readingTime: 5,
    date: '2024-11-02',
    author: 'Nadia El Amrani',
    authorRole: 'Experte rituels',
    hue: 34,
    featured: false,
    tags: ['routine', 'conseils'],
    content: [
      {
        paragraphs: [
          'L’argan convient à presque toutes les peaux, à condition d’ajuster la quantité et le moment de l’application.',
        ],
      },
      {
        heading: 'Peau mixte à grasse',
        paragraphs: [
          'Deux gouttes le soir uniquement, sur peau humide. Ajoutez le Masque d’Argile Sahara une fois par semaine sur la zone médiane.',
        ],
      },
      {
        heading: 'Peau sèche ou mature',
        paragraphs: [
          'Trois à quatre gouttes matin et soir, puis un baume le soir pour sceller. Le massage compte autant que le produit.',
        ],
      },
      {
        heading: 'Peau sensible',
        paragraphs: [
          'Commencez par l’huile pure non parfumée et testez toujours au pli du coude avant la première application sur le visage.',
        ],
      },
    ],
  },
]

export function findPostBySlug(slug: string): BlogPost | undefined {
  return blogPosts.find((post) => post.slug === slug)
}
