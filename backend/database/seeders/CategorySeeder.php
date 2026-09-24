<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domains\Catalog\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    /**
     * Arborescence du catalogue : [slug => [name, description, enfants]].
     */
    private const TREE = [
        [
            'name' => 'Huiles végétales',
            'slug' => 'huiles-vegetales',
            'icon' => 'droplet',
            'description' => 'Huiles pressées à froid, embouteillées au Maroc.',
            'is_featured' => true,
            'children' => [
                ['name' => "Huile d'argan", 'slug' => 'huile-argan', 'description' => "Huile d'argan alimentaire et cosmétique, 100 % pure."],
                ['name' => 'Huiles précieuses', 'slug' => 'huiles-precieuses', 'description' => 'Figue de barbarie, nigelle, pépins de raisin.'],
            ],
        ],
        [
            'name' => 'Soins du visage',
            'slug' => 'soins-visage',
            'icon' => 'sparkles',
            'description' => 'Crèmes, sérums et soins ciblés à base d\'argan.',
            'is_featured' => true,
            'children' => [
                ['name' => 'Crèmes visage', 'slug' => 'cremes-visage', 'description' => 'Hydratation jour et nuit.'],
                ['name' => 'Sérums', 'slug' => 'serums', 'description' => 'Concentrés d\'huiles précieuses.'],
            ],
        ],
        [
            'name' => 'Soins du corps',
            'slug' => 'soins-corps',
            'icon' => 'heart',
            'description' => 'Gommages, baumes et huiles corporelles.',
            'children' => [
                ['name' => 'Gommages', 'slug' => 'gommages', 'description' => 'Exfoliants doux aux ingrédients naturels.'],
                ['name' => 'Baumes & beurres', 'slug' => 'baumes-beurres', 'description' => 'Nutrition intense des zones sèches.'],
            ],
        ],
        [
            'name' => 'Savons & Hammam',
            'slug' => 'savons-hammam',
            'icon' => 'bath',
            'description' => 'Savon noir beldi, ghassoul et rituels du hammam.',
            'is_featured' => true,
            'children' => [],
        ],
        [
            'name' => 'Cheveux',
            'slug' => 'cheveux',
            'icon' => 'wind',
            'description' => 'Soins capillaires à l\'huile d\'argan.',
            'children' => [],
        ],
        [
            'name' => 'Coffrets cadeaux',
            'slug' => 'coffrets-cadeaux',
            'icon' => 'gift',
            'description' => 'Sélections prêtes à offrir, emballées à la main.',
            'is_featured' => true,
            'children' => [],
        ],
    ];

    public function run(): void
    {
        foreach (self::TREE as $position => $node) {
            $children = $node['children'] ?? [];
            unset($node['children']);

            $parent = Category::updateOrCreate(
                ['slug' => $node['slug']],
                $node + [
                    'position' => $position,
                    'depth' => 0,
                    'is_active' => true,
                    'seo_title' => $node['name'].' — AUROUS',
                    'seo_description' => $node['description'],
                ],
            );

            foreach ($children as $childPosition => $child) {
                Category::updateOrCreate(
                    ['slug' => $child['slug']],
                    $child + [
                        'parent_id' => $parent->getKey(),
                        'position' => $childPosition,
                        'depth' => 1,
                        'is_active' => true,
                        'seo_title' => $child['name'].' — AUROUS',
                        'seo_description' => $child['description'],
                    ],
                );
            }
        }
    }
}
