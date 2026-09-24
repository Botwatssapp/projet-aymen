<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domains\Catalog\Models\Attribute;
use App\Domains\Catalog\Models\AttributeValue;
use App\Domains\Catalog\Models\Brand;
use App\Domains\Catalog\Models\Category;
use App\Domains\Catalog\Models\Product;
use App\Domains\Catalog\Models\ProductAttribute;
use App\Domains\Catalog\Models\ProductImage;
use App\Domains\Catalog\Models\ProductTranslation;
use App\Domains\Catalog\Models\ProductVariant;
use App\Domains\Inventory\Models\Inventory;
use App\Domains\Inventory\Models\Warehouse;
use App\Domains\Inventory\Models\WarehouseStock;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Catalogue AUROUS : cosmétiques à l'huile d'argan, contenu FR par défaut.
 * Les descriptions restent strictement cosmétiques (aucune allégation santé).
 */
class CatalogSeeder extends Seeder
{
    public function run(): void
    {
        $brand = $this->brand();
        $attributes = $this->attributes();
        $warehouse = Warehouse::where('is_default', true)->first();

        foreach ($this->products() as $position => $data) {
            $this->createProduct($data, $brand, $attributes, $warehouse, $position);
        }
    }

    private function brand(): Brand
    {
        return Brand::updateOrCreate(
            ['slug' => 'aurous'],
            [
                'name' => 'AUROUS',
                'description' => "Maison marocaine de cosmétique naturelle. Nos huiles sont pressées à froid "
                    ."et embouteillées près d'Agadir, en coopération avec des coopératives féminines de la "
                    .'région de Taroudant.',
                'logo_path' => 'brands/aurous-logo.svg',
                'website' => 'https://aurous.com',
                'country_of_origin' => 'Maroc',
                'is_active' => true,
                'position' => 0,
                'seo_title' => 'AUROUS — Cosmétique naturelle marocaine',
                'seo_description' => "Huiles d'argan pressées à froid, soins visage et corps, savons du hammam.",
            ],
        );
    }

    /**
     * @return array<string, array<string, AttributeValue>>
     */
    private function attributes(): array
    {
        $definitions = [
            'contenance' => [
                'name' => 'Contenance',
                'type' => 'select',
                'unit' => 'ml',
                'is_variant_axis' => true,
                'values' => ['15 ml', '30 ml', '50 ml', '100 ml', '200 ml', '100 g', '200 g', '250 g', '500 g'],
            ],
            'type-de-peau' => [
                'name' => 'Type de peau',
                'type' => 'multiselect',
                'values' => ['Tous types', 'Sèche', 'Mixte', 'Grasse', 'Sensible'],
            ],
            'certification' => [
                'name' => 'Certification',
                'type' => 'select',
                'values' => ['Cosmos Organic', 'Ecocert', 'Commerce équitable', 'Non certifié'],
            ],
            'texture' => [
                'name' => 'Texture',
                'type' => 'select',
                'values' => ['Huile', 'Crème', 'Sérum', 'Baume', 'Solide', 'Pâte'],
            ],
        ];

        $resolved = [];

        foreach ($definitions as $slug => $definition) {
            $values = $definition['values'];
            unset($definition['values']);

            $attribute = Attribute::updateOrCreate(
                ['slug' => $slug],
                $definition + ['is_filterable' => true, 'is_visible' => true],
            );

            foreach ($values as $position => $value) {
                $resolved[$slug][$value] = AttributeValue::updateOrCreate(
                    ['attribute_id' => $attribute->getKey(), 'slug' => Str::slug($value)],
                    ['value' => $value, 'position' => $position],
                );
            }
        }

        return $resolved;
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, array<string, AttributeValue>>  $attributes
     */
    private function createProduct(
        array $data,
        Brand $brand,
        array $attributes,
        ?Warehouse $warehouse,
        int $position,
    ): void {
        $categories = $data['categories'];
        $variants = $data['variants'];
        $images = $data['images'] ?? [];
        $attributeMap = $data['attributes'] ?? [];
        $translations = $data['translations'] ?? [];

        unset($data['categories'], $data['variants'], $data['images'], $data['attributes'], $data['translations']);

        $product = Product::updateOrCreate(
            ['slug' => $data['slug']],
            $data + [
                'brand_id' => $brand->getKey(),
                'currency' => 'MAD',
                'origin' => 'Maroc',
                'is_published' => true,
                'published_at' => now()->subDays(30 - $position),
                'position' => $position,
                'stock_status' => Product::STOCK_IN,
                'seo_title' => $data['name'].' — AUROUS',
                'seo_description' => $data['short_description'],
            ],
        );

        $categoryIds = Category::whereIn('slug', $categories)->pluck('id', 'slug');
        $product->categories()->sync(
            collect($categories)
                ->filter(fn (string $slug) => $categoryIds->has($slug))
                ->mapWithKeys(fn (string $slug, int $index) => [
                    $categoryIds[$slug] => ['is_primary' => $index === 0, 'position' => $index],
                ])
                ->all()
        );

        foreach ($variants as $index => $variantData) {
            $stock = $variantData['stock'];
            unset($variantData['stock']);

            $variant = ProductVariant::updateOrCreate(
                ['sku' => $variantData['sku']],
                $variantData + [
                    'product_id' => $product->getKey(),
                    'is_default' => $index === 0,
                    'is_active' => true,
                    'position' => $index,
                    'stock' => $stock,
                ],
            );

            Inventory::updateOrCreate(
                ['product_variant_id' => $variant->getKey()],
                ['quantity' => $stock, 'reserved' => 0, 'low_stock_threshold' => 10],
            );

            if ($warehouse !== null) {
                WarehouseStock::updateOrCreate(
                    ['warehouse_id' => $warehouse->getKey(), 'product_variant_id' => $variant->getKey()],
                    ['quantity' => $stock, 'reserved' => 0],
                );
            }
        }

        foreach ($images as $index => $path) {
            ProductImage::updateOrCreate(
                ['product_id' => $product->getKey(), 'path' => $path],
                [
                    'disk' => 'public',
                    'alt' => $product->name,
                    'position' => $index,
                    'is_primary' => $index === 0,
                ],
            );
        }

        foreach ($attributeMap as $attributeSlug => $values) {
            foreach ((array) $values as $value) {
                $attributeValue = $attributes[$attributeSlug][$value] ?? null;

                if ($attributeValue === null) {
                    continue;
                }

                ProductAttribute::updateOrCreate(
                    [
                        'product_id' => $product->getKey(),
                        'attribute_id' => $attributeValue->attribute_id,
                        'attribute_value_id' => $attributeValue->getKey(),
                    ],
                    [],
                );
            }
        }

        foreach ($translations as $locale => $translation) {
            ProductTranslation::updateOrCreate(
                ['product_id' => $product->getKey(), 'locale' => $locale],
                $translation,
            );
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function products(): array
    {
        return [
            [
                'name' => "Huile d'Argan Bio Pure",
                'slug' => 'huile-argan-bio-pure',
                'sku' => 'AUR-ARG-BIO',
                'short_description' => "Huile d'argan 100 % pure, pressée à froid, certifiée bio. Visage, corps et cheveux.",
                'description' => "Notre huile d'argan bio est extraite d'amandons récoltés dans l'arganeraie de la "
                    ."région de Taroudant, puis pressée à froid sous 48 heures pour préserver sa richesse naturelle. "
                    ."Sa texture fine pénètre rapidement et laisse la peau souple, sans effet gras. "
                    ."Non filtrée chimiquement, sans parfum ajouté, sans conservateur.",
                'ingredients' => 'Argania Spinosa Kernel Oil* (100 %). *Issu de l\'agriculture biologique.',
                'usage_instructions' => "Appliquer 2 à 3 gouttes sur peau propre, matin et/ou soir, en massant "
                    ."délicatement. Sur les cheveux : répartir sur les pointes humides ou sèches. "
                    ."Conserver à l'abri de la lumière.",
                'benefits' => "Nourrit et assouplit la peau. Apporte de la brillance aux cheveux. "
                    .'Aide à renforcer les ongles cassants.',
                'certifications' => ['Cosmos Organic', 'Ecocert', 'Commerce équitable'],
                'price' => 189.00,
                'compare_at_price' => 229.00,
                'cost' => 78.00,
                'weight' => 0.085,
                'dimensions' => ['length' => 4.0, 'width' => 4.0, 'height' => 12.5, 'unit' => 'cm'],
                'is_featured' => true,
                'categories' => ['huile-argan', 'huiles-vegetales'],
                'attributes' => [
                    'type-de-peau' => ['Tous types', 'Sèche'],
                    'certification' => 'Cosmos Organic',
                    'texture' => 'Huile',
                ],
                'variants' => [
                    ['sku' => 'AUR-ARG-BIO-30', 'name' => '30 ml', 'volume' => '30 ml', 'size' => '30', 'price' => 189.00, 'compare_at_price' => 229.00, 'weight' => 0.085, 'stock' => 120],
                    ['sku' => 'AUR-ARG-BIO-50', 'name' => '50 ml', 'volume' => '50 ml', 'size' => '50', 'price' => 279.00, 'compare_at_price' => 329.00, 'weight' => 0.120, 'stock' => 90],
                    ['sku' => 'AUR-ARG-BIO-100', 'name' => '100 ml', 'volume' => '100 ml', 'size' => '100', 'price' => 449.00, 'compare_at_price' => 529.00, 'weight' => 0.210, 'stock' => 60],
                ],
                'images' => [
                    'products/huile-argan-bio-pure-1.jpg',
                    'products/huile-argan-bio-pure-2.jpg',
                    'products/huile-argan-bio-pure-3.jpg',
                ],
                'translations' => [
                    'en' => [
                        'name' => 'Pure Organic Argan Oil',
                        'short_description' => '100 % pure cold-pressed organic argan oil for face, body and hair.',
                        'description' => 'Cold-pressed within 48 hours of harvest in the Taroudant argan groves. '
                            .'A fine, fast-absorbing texture that leaves skin supple without a greasy finish.',
                        'usage_instructions' => 'Apply 2–3 drops to clean skin, morning and/or evening.',
                    ],
                ],
            ],
            [
                'name' => "Huile d'Argan Cosmétique Désodorisée",
                'slug' => 'huile-argan-desodorisee',
                'sku' => 'AUR-ARG-DES',
                'short_description' => "Huile d'argan cosmétique sans odeur, idéale en base de soin ou de massage.",
                'description' => "Obtenue par première pression à froid puis désodorisation mécanique à la vapeur, "
                    ."cette huile conserve ses qualités cosmétiques tout en perdant son odeur caractéristique. "
                    .'Un choix apprécié pour les soins du visage et les massages prolongés.',
                'ingredients' => 'Argania Spinosa Kernel Oil (100 %).',
                'usage_instructions' => 'Utiliser seule ou mélangée à votre crème habituelle. '
                    .'Convient au massage du corps.',
                'benefits' => 'Nourrit sans parfumer. Base neutre pour vos préparations maison.',
                'certifications' => ['Ecocert'],
                'price' => 159.00,
                'cost' => 64.00,
                'weight' => 0.120,
                'dimensions' => ['length' => 4.5, 'width' => 4.5, 'height' => 13.0, 'unit' => 'cm'],
                'categories' => ['huile-argan', 'huiles-vegetales'],
                'attributes' => ['type-de-peau' => ['Tous types', 'Sensible'], 'texture' => 'Huile'],
                'variants' => [
                    ['sku' => 'AUR-ARG-DES-50', 'name' => '50 ml', 'volume' => '50 ml', 'price' => 159.00, 'weight' => 0.120, 'stock' => 75],
                    ['sku' => 'AUR-ARG-DES-100', 'name' => '100 ml', 'volume' => '100 ml', 'price' => 259.00, 'weight' => 0.210, 'stock' => 48],
                ],
                'images' => ['products/huile-argan-desodorisee-1.jpg'],
            ],
            [
                'name' => 'Huile de Figue de Barbarie',
                'slug' => 'huile-figue-de-barbarie',
                'sku' => 'AUR-FIG-30',
                'short_description' => 'Huile précieuse pressée à froid à partir de pépins de figue de barbarie.',
                'description' => "Il faut près d'une tonne de fruits pour obtenir un litre de cette huile rare, "
                    ."extraite à froid des pépins de figue de barbarie du sud marocain. Sa texture très légère "
                    .'est particulièrement appréciée en soin du contour de l\'œil.',
                'ingredients' => 'Opuntia Ficus-Indica Seed Oil (100 %).',
                'usage_instructions' => 'Appliquer 1 à 2 gouttes le soir sur le visage et le contour des yeux, '
                    .'en tapotant du bout des doigts.',
                'benefits' => 'Confort et souplesse de la peau. Texture non grasse, absorption rapide.',
                'certifications' => ['Ecocert'],
                'price' => 549.00,
                'compare_at_price' => 629.00,
                'cost' => 260.00,
                'weight' => 0.070,
                'dimensions' => ['length' => 3.5, 'width' => 3.5, 'height' => 10.0, 'unit' => 'cm'],
                'is_featured' => true,
                'is_new' => true,
                'categories' => ['huiles-precieuses', 'huiles-vegetales', 'serums'],
                'attributes' => ['type-de-peau' => ['Sèche', 'Sensible'], 'texture' => 'Huile'],
                'variants' => [
                    ['sku' => 'AUR-FIG-30-V', 'name' => '30 ml', 'volume' => '30 ml', 'price' => 549.00, 'compare_at_price' => 629.00, 'weight' => 0.070, 'stock' => 35],
                ],
                'images' => ['products/huile-figue-barbarie-1.jpg', 'products/huile-figue-barbarie-2.jpg'],
            ],
            [
                'name' => "Crème Hydratante Jour à l'Argan",
                'slug' => 'creme-hydratante-jour-argan',
                'sku' => 'AUR-CRJ-50',
                'short_description' => "Crème légère à l'huile d'argan et beurre de karité, pour une hydratation quotidienne.",
                'description' => "Une crème fondante formulée à 22 % d'huile d'argan bio et enrichie en beurre de "
                    ."karité. Sa texture non collante s'absorbe rapidement et prépare parfaitement la peau au maquillage.",
                'ingredients' => 'Aqua, Argania Spinosa Kernel Oil*, Butyrospermum Parkii Butter*, '
                    .'Glycerin, Cetearyl Alcohol, Glyceryl Stearate, Tocopherol, Parfum (naturel), '
                    .'Benzyl Alcohol, Dehydroacetic Acid. *Ingrédients bio.',
                'usage_instructions' => 'Appliquer chaque matin sur le visage et le cou nettoyés, '
                    .'en évitant le contour des yeux.',
                'benefits' => 'Hydrate durablement. Laisse un fini mat et confortable.',
                'certifications' => ['Cosmos Organic'],
                'price' => 249.00,
                'cost' => 96.00,
                'weight' => 0.145,
                'dimensions' => ['length' => 6.0, 'width' => 6.0, 'height' => 5.0, 'unit' => 'cm'],
                'is_featured' => true,
                'categories' => ['cremes-visage', 'soins-visage'],
                'attributes' => ['type-de-peau' => ['Tous types', 'Mixte'], 'texture' => 'Crème'],
                'variants' => [
                    ['sku' => 'AUR-CRJ-50-V', 'name' => '50 ml', 'volume' => '50 ml', 'price' => 249.00, 'weight' => 0.145, 'stock' => 80],
                ],
                'images' => ['products/creme-jour-argan-1.jpg', 'products/creme-jour-argan-2.jpg'],
            ],
            [
                'name' => 'Crème Riche Nuit Argan & Figue de Barbarie',
                'slug' => 'creme-riche-nuit-argan-figue',
                'sku' => 'AUR-CRN-50',
                'short_description' => 'Crème nourrissante de nuit associant argan et figue de barbarie.',
                'description' => "Un soin plus riche, pensé pour la nuit, qui associe huile d'argan et huile de "
                    ."pépins de figue de barbarie. Au réveil, la peau est souple et reposée.",
                'ingredients' => 'Aqua, Argania Spinosa Kernel Oil*, Opuntia Ficus-Indica Seed Oil, '
                    .'Butyrospermum Parkii Butter*, Glycerin, Cetearyl Alcohol, Squalane, Tocopherol, '
                    .'Benzyl Alcohol, Dehydroacetic Acid. *Ingrédients bio.',
                'usage_instructions' => 'Appliquer le soir sur le visage et le cou, par mouvements circulaires.',
                'benefits' => 'Nourrit intensément pendant la nuit. Restaure le confort des peaux sèches.',
                'certifications' => ['Cosmos Organic'],
                'price' => 329.00,
                'compare_at_price' => 379.00,
                'cost' => 132.00,
                'weight' => 0.150,
                'dimensions' => ['length' => 6.0, 'width' => 6.0, 'height' => 5.0, 'unit' => 'cm'],
                'categories' => ['cremes-visage', 'soins-visage'],
                'attributes' => ['type-de-peau' => ['Sèche'], 'texture' => 'Crème'],
                'variants' => [
                    ['sku' => 'AUR-CRN-50-V', 'name' => '50 ml', 'volume' => '50 ml', 'price' => 329.00, 'compare_at_price' => 379.00, 'weight' => 0.150, 'stock' => 55],
                ],
                'images' => ['products/creme-nuit-argan-figue-1.jpg'],
            ],
            [
                'name' => 'Sérum Visage Argan & Vitamine E',
                'slug' => 'serum-visage-argan-vitamine-e',
                'sku' => 'AUR-SER-30',
                'short_description' => "Sérum concentré à l'huile d'argan et vitamine E naturelle.",
                'description' => "Un sérum huileux léger qui associe huile d'argan bio, squalane végétal et "
                    .'vitamine E naturelle. Quelques gouttes suffisent pour un fini satiné.',
                'ingredients' => 'Argania Spinosa Kernel Oil*, Squalane, Simmondsia Chinensis Seed Oil*, '
                    .'Tocopherol, Rosa Damascena Flower Oil. *Ingrédients bio.',
                'usage_instructions' => 'Appliquer 3 à 4 gouttes matin et soir avant la crème, '
                    .'sur peau légèrement humide.',
                'benefits' => 'Lisse le grain de peau. Apporte éclat et souplesse.',
                'certifications' => ['Ecocert'],
                'price' => 289.00,
                'cost' => 110.00,
                'weight' => 0.075,
                'dimensions' => ['length' => 3.5, 'width' => 3.5, 'height' => 11.0, 'unit' => 'cm'],
                'is_new' => true,
                'categories' => ['serums', 'soins-visage'],
                'attributes' => ['type-de-peau' => ['Tous types'], 'texture' => 'Sérum'],
                'variants' => [
                    ['sku' => 'AUR-SER-30-V', 'name' => '30 ml', 'volume' => '30 ml', 'price' => 289.00, 'weight' => 0.075, 'stock' => 65],
                ],
                'images' => ['products/serum-argan-vitamine-e-1.jpg'],
            ],
            [
                'name' => 'Savon Noir Beldi à l\'Eucalyptus',
                'slug' => 'savon-noir-beldi-eucalyptus',
                'sku' => 'AUR-SNB',
                'short_description' => 'Savon noir traditionnel à base d\'olives, parfumé à l\'eucalyptus.',
                'description' => "Le savon noir beldi est le point de départ du rituel du hammam. Préparé à partir "
                    ."de pâte d'olives noires et d'huile d'olive, il s'utilise avant le gommage au gant de kessa.",
                'ingredients' => 'Olea Europaea Fruit Oil, Potassium Hydroxide, Aqua, Olea Europaea Fruit, '
                    .'Eucalyptus Globulus Leaf Oil.',
                'usage_instructions' => "Appliquer sur peau humide en hammam ou sous la douche chaude, "
                    ."laisser agir 5 minutes, puis rincer et gommer au gant de kessa. Éviter le contour des yeux.",
                'benefits' => 'Prépare la peau au gommage. Laisse un parfum frais d\'eucalyptus.',
                'certifications' => ['Non certifié'],
                'price' => 79.00,
                'cost' => 22.00,
                'weight' => 0.220,
                'dimensions' => ['length' => 8.0, 'width' => 8.0, 'height' => 7.0, 'unit' => 'cm'],
                'categories' => ['savons-hammam', 'soins-corps'],
                'attributes' => ['type-de-peau' => ['Tous types'], 'texture' => 'Pâte'],
                'variants' => [
                    ['sku' => 'AUR-SNB-200', 'name' => '200 g', 'size' => '200 g', 'price' => 79.00, 'weight' => 0.220, 'stock' => 140],
                    ['sku' => 'AUR-SNB-500', 'name' => '500 g', 'size' => '500 g', 'price' => 149.00, 'weight' => 0.530, 'stock' => 85],
                ],
                'images' => ['products/savon-noir-beldi-1.jpg', 'products/savon-noir-beldi-2.jpg'],
            ],
            [
                'name' => "Savon d'Alep Surgras à l'Argan",
                'slug' => 'savon-alep-surgras-argan',
                'sku' => 'AUR-SAL-100',
                'short_description' => "Savon solide surgras enrichi en huile d'argan, pour le visage et le corps.",
                'description' => "Fabriqué à froid puis séché lentement pendant six semaines, ce savon surgras "
                    ."contient 8 % d'huile d'argan non saponifiée. Une mousse douce et crémeuse.",
                'ingredients' => 'Sodium Olivate, Sodium Cocoate, Aqua, Argania Spinosa Kernel Oil*, '
                    .'Laurus Nobilis Oil, Glycerin. *Ingrédient bio.',
                'usage_instructions' => 'Faire mousser entre les mains humides, appliquer sur le visage '
                    .'ou le corps, puis rincer.',
                'benefits' => 'Nettoie sans dessécher. Convient à un usage quotidien.',
                'certifications' => ['Ecocert'],
                'price' => 59.00,
                'cost' => 18.00,
                'weight' => 0.110,
                'dimensions' => ['length' => 7.0, 'width' => 5.0, 'height' => 3.0, 'unit' => 'cm'],
                'categories' => ['savons-hammam'],
                'attributes' => ['type-de-peau' => ['Tous types', 'Sensible'], 'texture' => 'Solide'],
                'variants' => [
                    ['sku' => 'AUR-SAL-100-V', 'name' => '100 g', 'size' => '100 g', 'price' => 59.00, 'weight' => 0.110, 'stock' => 200],
                ],
                'images' => ['products/savon-alep-argan-1.jpg'],
            ],
            [
                'name' => 'Ghassoul Rhassoul Argile Naturelle',
                'slug' => 'ghassoul-rhassoul-argile',
                'sku' => 'AUR-GHA-250',
                'short_description' => 'Argile minérale de l\'Atlas, en poudre, pour masques visage, corps et cheveux.',
                'description' => "Extrait des gisements du Moyen Atlas, le ghassoul est une argile lavante "
                    ."traditionnellement utilisée au hammam. Livré en poudre fine à mélanger avec de l'eau tiède.",
                'ingredients' => 'Moroccan Lava Clay (Ghassoul) 100 %.',
                'usage_instructions' => "Mélanger 2 cuillères à soupe avec de l'eau tiède jusqu'à obtenir une pâte. "
                    ."Appliquer 10 minutes, puis rincer abondamment. 1 à 2 fois par semaine.",
                'benefits' => 'Purifie et matifie. Laisse les cheveux légers et souples.',
                'certifications' => ['Non certifié'],
                'price' => 69.00,
                'cost' => 19.00,
                'weight' => 0.260,
                'dimensions' => ['length' => 10.0, 'width' => 6.0, 'height' => 15.0, 'unit' => 'cm'],
                'categories' => ['savons-hammam', 'cheveux'],
                'attributes' => ['type-de-peau' => ['Grasse', 'Mixte'], 'texture' => 'Pâte'],
                'variants' => [
                    ['sku' => 'AUR-GHA-250-V', 'name' => '250 g', 'size' => '250 g', 'price' => 69.00, 'weight' => 0.260, 'stock' => 160],
                    ['sku' => 'AUR-GHA-500-V', 'name' => '500 g', 'size' => '500 g', 'price' => 119.00, 'weight' => 0.520, 'stock' => 70],
                ],
                'images' => ['products/ghassoul-argile-1.jpg'],
            ],
            [
                'name' => 'Gommage Corps Argan & Noyaux d\'Abricot',
                'slug' => 'gommage-corps-argan-abricot',
                'sku' => 'AUR-GOM-200',
                'short_description' => 'Gommage exfoliant aux poudres de noyaux d\'abricot et huile d\'argan.',
                'description' => "Un gommage riche qui associe une base d'huile d'argan à des poudres de noyaux "
                    .'d\'abricot finement broyées. La peau est lisse et parfumée à la fleur d\'oranger.',
                'ingredients' => 'Sucrose, Argania Spinosa Kernel Oil*, Prunus Armeniaca Seed Powder, '
                    .'Cocos Nucifera Oil*, Citrus Aurantium Flower Water, Tocopherol. *Ingrédients bio.',
                'usage_instructions' => 'Sur peau humide, masser par mouvements circulaires en insistant sur '
                    .'les zones rugueuses, puis rincer. 1 fois par semaine.',
                'benefits' => 'Lisse et affine le grain de peau du corps. Laisse la peau nourrie.',
                'certifications' => ['Cosmos Organic'],
                'price' => 169.00,
                'cost' => 58.00,
                'weight' => 0.240,
                'dimensions' => ['length' => 8.0, 'width' => 8.0, 'height' => 9.0, 'unit' => 'cm'],
                'categories' => ['gommages', 'soins-corps'],
                'attributes' => ['type-de-peau' => ['Tous types'], 'texture' => 'Pâte'],
                'variants' => [
                    ['sku' => 'AUR-GOM-200-V', 'name' => '200 ml', 'volume' => '200 ml', 'price' => 169.00, 'weight' => 0.240, 'stock' => 90],
                ],
                'images' => ['products/gommage-corps-argan-1.jpg'],
            ],
            [
                'name' => 'Baume à Lèvres Argan & Miel',
                'slug' => 'baume-levres-argan-miel',
                'sku' => 'AUR-BAL-15',
                'short_description' => 'Baume fondant à l\'huile d\'argan, cire d\'abeille et miel du Souss.',
                'description' => "Un baume riche et fondant pour les lèvres sèches, formulé avec de la cire "
                    .'d\'abeille, du miel du Souss et de l\'huile d\'argan bio. Sans parfum de synthèse.',
                'ingredients' => 'Butyrospermum Parkii Butter*, Cera Alba, Argania Spinosa Kernel Oil*, '
                    .'Mel, Tocopherol. *Ingrédients bio.',
                'usage_instructions' => 'Appliquer sur les lèvres aussi souvent que nécessaire.',
                'benefits' => 'Nourrit et protège les lèvres sèches. Fini brillant non collant.',
                'certifications' => ['Cosmos Organic'],
                'price' => 45.00,
                'cost' => 12.00,
                'weight' => 0.020,
                'dimensions' => ['length' => 4.0, 'width' => 4.0, 'height' => 2.0, 'unit' => 'cm'],
                'categories' => ['baumes-beurres', 'soins-corps'],
                'attributes' => ['type-de-peau' => ['Sèche', 'Sensible'], 'texture' => 'Baume'],
                'variants' => [
                    ['sku' => 'AUR-BAL-15-V', 'name' => '15 ml', 'volume' => '15 ml', 'price' => 45.00, 'weight' => 0.020, 'stock' => 240],
                ],
                'images' => ['products/baume-levres-argan-1.jpg'],
            ],
            [
                'name' => 'Shampoing Solide Argan & Ghassoul',
                'slug' => 'shampoing-solide-argan-ghassoul',
                'sku' => 'AUR-SHS-100',
                'short_description' => 'Shampoing solide sans sulfate, à l\'huile d\'argan et au ghassoul.',
                'description' => "Un shampoing solide compact qui remplace environ deux flacons de shampoing "
                    ."liquide. Sa formule sans sulfate associe huile d'argan et ghassoul de l'Atlas.",
                'ingredients' => 'Sodium Cocoyl Isethionate, Moroccan Lava Clay, Argania Spinosa Kernel Oil*, '
                    .'Cocos Nucifera Oil*, Panthenol, Rosmarinus Officinalis Leaf Oil. *Ingrédients bio.',
                'usage_instructions' => 'Frotter le pain humide entre les mains ou directement sur les cheveux '
                    .'mouillés, masser le cuir chevelu, puis rincer. Laisser sécher sur un porte-savon.',
                'benefits' => 'Nettoie en douceur. Facilite le démêlage et la brillance.',
                'certifications' => ['Cosmos Organic'],
                'price' => 89.00,
                'cost' => 28.00,
                'weight' => 0.105,
                'dimensions' => ['length' => 6.0, 'width' => 6.0, 'height' => 3.0, 'unit' => 'cm'],
                'is_new' => true,
                'categories' => ['cheveux'],
                'attributes' => ['texture' => 'Solide'],
                'variants' => [
                    ['sku' => 'AUR-SHS-100-V', 'name' => '100 g', 'size' => '100 g', 'price' => 89.00, 'weight' => 0.105, 'stock' => 130],
                ],
                'images' => ['products/shampoing-solide-argan-1.jpg'],
            ],
            [
                'name' => 'Coffret Découverte AUROUS',
                'slug' => 'coffret-decouverte-aurous',
                'sku' => 'AUR-BOX-DEC',
                'short_description' => 'Trois essentiels en format découverte, dans un coffret en carton recyclé.',
                'description' => "Le coffret idéal pour découvrir la maison : huile d'argan bio 30 ml, "
                    ."savon d'Alep surgras 100 g et baume à lèvres 15 ml. Présenté dans un coffret en carton "
                    .'recyclé, avec une carte message vierge.',
                'ingredients' => 'Voir la composition détaillée de chaque produit inclus.',
                'usage_instructions' => 'Se référer au mode d\'emploi de chaque produit du coffret.',
                'benefits' => 'Un format cadeau prêt à offrir, sans plastique.',
                'certifications' => ['Commerce équitable'],
                'price' => 269.00,
                'compare_at_price' => 293.00,
                'cost' => 108.00,
                'weight' => 0.320,
                'dimensions' => ['length' => 20.0, 'width' => 12.0, 'height' => 7.0, 'unit' => 'cm'],
                'is_featured' => true,
                'categories' => ['coffrets-cadeaux'],
                'attributes' => ['certification' => 'Commerce équitable'],
                'variants' => [
                    ['sku' => 'AUR-BOX-DEC-V', 'name' => 'Coffret 3 produits', 'price' => 269.00, 'compare_at_price' => 293.00, 'weight' => 0.320, 'stock' => 45],
                ],
                'images' => ['products/coffret-decouverte-1.jpg', 'products/coffret-decouverte-2.jpg'],
            ],
            [
                'name' => 'Coffret Prestige Rituel Argan',
                'slug' => 'coffret-prestige-rituel-argan',
                'sku' => 'AUR-BOX-PRE',
                'short_description' => 'Le rituel complet visage et hammam, dans un coffret en bois de thuya.',
                'description' => "Notre coffret le plus complet : huile d'argan bio 100 ml, crème de jour 50 ml, "
                    ."sérum 30 ml, savon noir beldi 200 g et gant de kessa. Le coffret en bois de thuya "
                    .'est fabriqué par des artisans d\'Essaouira.',
                'ingredients' => 'Voir la composition détaillée de chaque produit inclus.',
                'usage_instructions' => 'Un livret de rituel en français est inclus dans le coffret.',
                'benefits' => 'Une sélection complète, présentée dans un écrin artisanal réutilisable.',
                'certifications' => ['Cosmos Organic', 'Commerce équitable'],
                'price' => 899.00,
                'compare_at_price' => 1045.00,
                'cost' => 360.00,
                'weight' => 0.950,
                'dimensions' => ['length' => 28.0, 'width' => 18.0, 'height' => 9.0, 'unit' => 'cm'],
                'is_featured' => true,
                'categories' => ['coffrets-cadeaux'],
                'attributes' => ['certification' => 'Cosmos Organic'],
                'variants' => [
                    ['sku' => 'AUR-BOX-PRE-V', 'name' => 'Coffret 5 pièces', 'price' => 899.00, 'compare_at_price' => 1045.00, 'weight' => 0.950, 'stock' => 20],
                ],
                'images' => ['products/coffret-prestige-1.jpg', 'products/coffret-prestige-2.jpg'],
            ],
        ];
    }
}
