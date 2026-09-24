<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domains\CMS\Models\Menu;
use App\Domains\CMS\Models\MenuItem;
use App\Domains\CMS\Models\Page;
use App\Domains\CMS\Models\Post;
use App\Domains\CMS\Models\PostCategory;
use App\Domains\CMS\Models\Tag;
use App\Domains\Users\Models\User;
use Illuminate\Database\Seeder;

class CmsSeeder extends Seeder
{
    public function run(): void
    {
        $this->pages();
        $this->posts();
        $this->menus();
    }

    private function pages(): void
    {
        $pages = [
            [
                'slug' => 'a-propos',
                'title' => 'À propos d\'AUROUS',
                'body' => "AUROUS est née à Agadir d'une envie simple : proposer une huile d'argan que l'on "
                    ."connaît de bout en bout, du ramassage des fruits jusqu'au flacon.\n\n"
                    ."Nous travaillons avec trois coopératives féminines de la région de Taroudant. "
                    ."Les amandons sont pressés à froid dans notre atelier sous 48 heures, puis embouteillés "
                    ."en petites séries.\n\nNos formules sont courtes, lisibles et sans parfum de synthèse.",
            ],
            [
                'slug' => 'livraison-et-retours',
                'title' => 'Livraison et retours',
                'body' => "**Maroc** — Expédition sous 24 à 48 h ouvrées. Livraison offerte dès 600 MAD.\n\n"
                    ."**International** — Livraison suivie en 5 à 8 jours ouvrés vers l'Europe et la Suisse, "
                    ."8 à 15 jours vers l'Amérique du Nord et le Golfe. Les droits de douane restent à la "
                    ."charge du destinataire.\n\n**Retours** — Vous disposez de 14 jours après réception pour "
                    .'nous retourner un produit non ouvert, dans son emballage d\'origine.',
            ],
            [
                'slug' => 'conditions-generales-de-vente',
                'title' => 'Conditions générales de vente',
                'body' => "Les présentes conditions régissent les ventes réalisées sur aurous.com.\n\n"
                    ."**Prix** — Les prix sont indiqués en dirhams marocains, toutes taxes comprises.\n\n"
                    ."**Commande** — Toute commande vaut acceptation des présentes conditions.\n\n"
                    .'**Droit de rétractation** — 14 jours à compter de la réception, pour les produits non ouverts.',
            ],
            [
                'slug' => 'politique-de-confidentialite',
                'title' => 'Politique de confidentialité',
                'body' => "Nous collectons uniquement les données nécessaires au traitement de vos commandes "
                    ."et à l'amélioration de la boutique.\n\nLes adresses IP enregistrées à des fins "
                    ."statistiques sont anonymisées. Aucune donnée de carte bancaire n'est stockée sur nos "
                    ."serveurs : les paiements sont traités par nos prestataires certifiés PCI-DSS.\n\n"
                    .'Vous pouvez demander l\'accès, la rectification ou la suppression de vos données à tout moment.',
            ],
            [
                'slug' => 'nos-engagements',
                'title' => 'Nos engagements',
                'body' => "**Traçabilité** — Chaque lot porte la référence de la coopérative d'origine.\n\n"
                    ."**Rémunération** — Nous achetons les amandons au-dessus du prix de marché local.\n\n"
                    ."**Emballages** — Flacons en verre ambré, coffrets en carton recyclé, zéro plastique "
                    .'dans nos envois.',
            ],
        ];

        foreach ($pages as $page) {
            Page::updateOrCreate(
                ['slug' => $page['slug']],
                $page + [
                    'locale' => 'fr',
                    'template' => 'default',
                    'status' => 'published',
                    'published_at' => now()->subMonth(),
                    'seo_title' => $page['title'].' — AUROUS',
                ],
            );
        }
    }

    private function posts(): void
    {
        $categories = [
            ['slug' => 'rituels', 'name' => 'Rituels', 'description' => 'Gestes et routines de soin.'],
            ['slug' => 'ingredients', 'name' => 'Ingrédients', 'description' => 'Origine et usages de nos matières premières.'],
            ['slug' => 'maison-aurous', 'name' => 'La maison', 'description' => 'Coulisses de l\'atelier et des coopératives.'],
        ];

        foreach ($categories as $position => $category) {
            PostCategory::updateOrCreate(
                ['slug' => $category['slug']],
                $category + ['position' => $position, 'is_active' => true],
            );
        }

        $tags = ['argan', 'hammam', 'cheveux', 'visage', 'artisanat', 'bio'];

        foreach ($tags as $tag) {
            Tag::updateOrCreate(['slug' => $tag], ['name' => ucfirst($tag)]);
        }

        $author = User::where('email', 'admin@aurous.com')->first();

        $posts = [
            [
                'slug' => 'comment-reconnaitre-une-vraie-huile-argan',
                'title' => "Comment reconnaître une vraie huile d'argan",
                'category' => 'ingredients',
                'excerpt' => "Couleur, odeur, prix au litre, mentions d'étiquette : cinq repères simples "
                    .'pour éviter les mélanges.',
                'body' => "Une huile d'argan cosmétique pure est jaune pâle à doré clair, jamais transparente "
                    ."comme de l'eau. Son odeur est discrète, légèrement noisetée.\n\n"
                    ."**1. L'étiquette** — Un seul ingrédient doit apparaître : *Argania Spinosa Kernel Oil*. "
                    ."Toute mention d'une autre huile signale un mélange.\n\n"
                    ."**2. Le prix** — Il faut environ 30 kg de fruits pour un litre d'huile. "
                    ."En dessous d'un certain prix, la pureté est peu probable.\n\n"
                    ."**3. Le flacon** — Le verre ambré protège l'huile de la lumière.\n\n"
                    ."**4. Le toucher** — L'huile pénètre en une à deux minutes sans laisser de film gras.\n\n"
                    .'**5. La traçabilité** — Un lot sérieux indique la région et la date de pressage.',
                'tags' => ['argan', 'bio'],
                'reading_minutes' => 4,
            ],
            [
                'slug' => 'rituel-hammam-en-cinq-etapes',
                'title' => 'Le rituel du hammam en cinq étapes',
                'category' => 'rituels',
                'excerpt' => 'Savon noir, gant de kessa, ghassoul : l\'ordre des gestes et les temps de pause.',
                'body' => "Le hammam se pratique sans précipitation. Comptez une heure.\n\n"
                    ."**1. La chaleur** — Dix minutes pour laisser la peau s'assouplir.\n\n"
                    ."**2. Le savon noir** — Appliquer sur peau humide, laisser agir cinq minutes.\n\n"
                    ."**3. Le gant de kessa** — Gommer par mouvements longs, du bas vers le haut.\n\n"
                    ."**4. Le ghassoul** — Une pâte d'argile et d'eau tiède, dix minutes sur le visage "
                    ."et les cheveux.\n\n"
                    .'**5. L\'huile** — Quelques gouttes d\'argan sur peau encore tiède, en massage.',
                'tags' => ['hammam', 'rituels'],
                'reading_minutes' => 5,
            ],
            [
                'slug' => 'nos-cooperatives-de-taroudant',
                'title' => 'Nos coopératives de Taroudant',
                'category' => 'maison-aurous',
                'excerpt' => 'Portrait des trois coopératives féminines avec lesquelles nous travaillons depuis 2019.',
                'body' => "L'arganeraie couvre près de 800 000 hectares dans le sud-ouest marocain. "
                    ."C'est là, entre Taroudant et Aït Baha, que nous nous approvisionnons.\n\n"
                    ."Trois coopératives féminines assurent le ramassage et le concassage des noix. "
                    ."Le concassage reste manuel : aucune machine ne sépare aussi bien l'amandon de la coque "
                    ."sans l'abîmer.\n\n"
                    .'Nous achetons les amandons au-dessus du prix de marché local et publions chaque année '
                    .'le volume acheté par coopérative.',
                'tags' => ['artisanat', 'argan'],
                'reading_minutes' => 6,
            ],
            [
                'slug' => 'huile-argan-cheveux-mode-emploi',
                'title' => "Huile d'argan sur les cheveux : mode d'emploi",
                'category' => 'rituels',
                'excerpt' => 'Avant-shampoing, sur pointes humides ou en finition : trois usages et les quantités.',
                'body' => "L'erreur la plus fréquente est la surdose. Deux à trois gouttes suffisent "
                    ."pour des cheveux mi-longs.\n\n"
                    ."**En bain avant-shampoing** — Répartir une cuillère à café sur cheveux secs, "
                    ."laisser trente minutes, puis laver.\n\n"
                    ."**Sur pointes humides** — Deux gouttes après la douche, sur les dix derniers centimètres.\n\n"
                    .'**En finition** — Une goutte chauffée entre les paumes, passée sur les cheveux secs.',
                'tags' => ['cheveux', 'argan'],
                'reading_minutes' => 3,
            ],
        ];

        foreach ($posts as $index => $data) {
            $categoryId = PostCategory::where('slug', $data['category'])->value('id');
            $tags = $data['tags'];
            unset($data['category'], $data['tags']);

            $post = Post::updateOrCreate(
                ['slug' => $data['slug']],
                $data + [
                    'post_category_id' => $categoryId,
                    'user_id' => $author?->getKey(),
                    'locale' => 'fr',
                    'status' => 'published',
                    'published_at' => now()->subWeeks($index + 1),
                    'cover_path' => 'posts/'.$data['slug'].'.jpg',
                    'seo_title' => $data['title'].' — Journal AUROUS',
                    'seo_description' => $data['excerpt'],
                ],
            );

            $post->tags()->sync(Tag::whereIn('slug', $tags)->pluck('id')->all());
        }
    }

    private function menus(): void
    {
        $header = Menu::updateOrCreate(
            ['slug' => 'header-principal'],
            ['name' => 'Menu principal', 'location' => 'header', 'is_active' => true],
        );

        $items = [
            ['label' => 'Huiles', 'type' => 'category', 'url' => '/categories/huiles-vegetales', 'children' => [
                ['label' => "Huile d'argan", 'type' => 'category', 'url' => '/categories/huile-argan'],
                ['label' => 'Huiles précieuses', 'type' => 'category', 'url' => '/categories/huiles-precieuses'],
            ]],
            ['label' => 'Visage', 'type' => 'category', 'url' => '/categories/soins-visage', 'children' => [
                ['label' => 'Crèmes', 'type' => 'category', 'url' => '/categories/cremes-visage'],
                ['label' => 'Sérums', 'type' => 'category', 'url' => '/categories/serums'],
            ]],
            ['label' => 'Corps', 'type' => 'category', 'url' => '/categories/soins-corps', 'children' => []],
            ['label' => 'Hammam', 'type' => 'category', 'url' => '/categories/savons-hammam', 'children' => []],
            ['label' => 'Coffrets', 'type' => 'category', 'url' => '/categories/coffrets-cadeaux', 'children' => []],
            ['label' => 'Journal', 'type' => 'url', 'url' => '/journal', 'children' => []],
        ];

        foreach ($items as $position => $item) {
            $children = $item['children'];
            unset($item['children']);

            $parent = MenuItem::updateOrCreate(
                ['menu_id' => $header->getKey(), 'label' => $item['label'], 'parent_id' => null],
                $item + ['position' => $position, 'is_active' => true],
            );

            foreach ($children as $childPosition => $child) {
                MenuItem::updateOrCreate(
                    ['menu_id' => $header->getKey(), 'label' => $child['label'], 'parent_id' => $parent->getKey()],
                    $child + ['position' => $childPosition, 'is_active' => true],
                );
            }
        }

        $footer = Menu::updateOrCreate(
            ['slug' => 'footer-informations'],
            ['name' => 'Informations', 'location' => 'footer', 'is_active' => true],
        );

        $footerItems = [
            ['label' => 'À propos', 'type' => 'page', 'url' => '/pages/a-propos'],
            ['label' => 'Livraison et retours', 'type' => 'page', 'url' => '/pages/livraison-et-retours'],
            ['label' => 'Nos engagements', 'type' => 'page', 'url' => '/pages/nos-engagements'],
            ['label' => 'CGV', 'type' => 'page', 'url' => '/pages/conditions-generales-de-vente'],
            ['label' => 'Confidentialité', 'type' => 'page', 'url' => '/pages/politique-de-confidentialite'],
        ];

        foreach ($footerItems as $position => $item) {
            MenuItem::updateOrCreate(
                ['menu_id' => $footer->getKey(), 'label' => $item['label'], 'parent_id' => null],
                $item + ['position' => $position, 'is_active' => true],
            );
        }
    }
}
