export interface NavLink {
  labelKey: string
  to: string
}

export const primaryNav: NavLink[] = [
  { labelKey: 'nav.boutique', to: '/boutique' },
  { labelKey: 'nav.arganCare', to: '/boutique?categorie=pure-argan' },
  { labelKey: 'nav.rituals', to: '/nos-rituels' },
  { labelKey: 'nav.heritage', to: '/notre-histoire' },
  { labelKey: 'nav.journal', to: '/journal' },
]

export const footerNav: { titleKey: string; links: NavLink[] }[] = [
  {
    titleKey: 'footer.explore',
    links: [
      { labelKey: 'nav.boutique', to: '/boutique' },
      { labelKey: 'nav.rituals', to: '/nos-rituels' },
      { labelKey: 'pages.ourStory', to: '/notre-histoire' },
      { labelKey: 'pages.blog', to: '/journal' },
    ],
  },
  {
    titleKey: 'footer.support',
    links: [
      { labelKey: 'pages.contact', to: '/contact' },
      { labelKey: 'pages.faq', to: '/faq' },
      { labelKey: 'pages.shippingPolicy', to: '/livraison' },
      { labelKey: 'order.trackingTitle', to: '/suivi-commande' },
    ],
  },
  {
    titleKey: 'footer.legal',
    links: [
      { labelKey: 'pages.privacy', to: '/confidentialite' },
      { labelKey: 'pages.terms', to: '/conditions' },
      { labelKey: 'pages.returnPolicy', to: '/retours' },
      { labelKey: 'pages.about', to: '/a-propos' },
    ],
  },
]

export const accountNav: NavLink[] = [
  { labelKey: 'account.dashboard', to: '/compte' },
  { labelKey: 'account.orders', to: '/compte/commandes' },
  { labelKey: 'returns.historyTitle', to: '/compte/retours' },
  { labelKey: 'account.wishlist', to: '/compte/favoris' },
  { labelKey: 'account.addresses', to: '/compte/adresses' },
  { labelKey: 'account.reviews', to: '/compte/avis' },
  { labelKey: 'account.profile', to: '/compte/profil' },
]

export const adminNav: { labelKey: string; to: string; icon: string }[] = [
  { labelKey: 'admin.dashboard', to: '/admin', icon: 'grid' },
  { labelKey: 'admin.orders', to: '/admin/commandes', icon: 'orders' },
  { labelKey: 'admin.returns', to: '/admin/retours', icon: 'orders' },
  { labelKey: 'admin.catalog', to: '/admin/catalogue', icon: 'catalog' },
  { labelKey: 'admin.inventory', to: '/admin/inventaire', icon: 'catalog' },
  { labelKey: 'admin.customers', to: '/admin/clients', icon: 'customers' },
  { labelKey: 'admin.analytics', to: '/admin/analyses', icon: 'analytics' },
]
