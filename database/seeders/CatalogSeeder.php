<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;

/** Catalogue de départ d'une quincaillerie (modifiable ensuite dans le panneau). */
class CatalogSeeder extends Seeder
{
    public function run(): void
    {
        $catalog = [
            'Électricité' => [
                ['Câble électrique 2,5 mm² (rouleau 100 m)', 'rouleau', 40, 5, 38, 45, 52],
                ['Disjoncteur 16 A', 'pièce', 120, 20, 3.5, 5, 7],
                ['Interrupteur simple encastrable', 'pièce', 200, 30, 0.8, 1.5, 2.5],
                ['Ampoule LED 12 W E27', 'pièce', 300, 50, 0.9, 1.8, 2.5],
            ],
            'Plomberie' => [
                ['Tuyau PVC Ø 110 mm (barre 4 m)', 'barre', 80, 10, 9, 12, 15],
                ['Robinet laiton 1/2"', 'pièce', 60, 10, 4, 6.5, 9],
                ['Colle PVC 250 ml', 'pièce', 45, 10, 2.5, 4, 5.5],
            ],
            'Outillage' => [
                ['Marteau de coffreur 600 g', 'pièce', 35, 5, 6, 9, 12],
                ['Perceuse à percussion 800 W', 'pièce', 12, 3, 45, 65, 80],
                ['Disque à tronçonner métal 230 mm', 'pièce', 150, 25, 1.2, 2, 3],
                ['Baguettes de soudure 2,5 mm (paquet 5 kg)', 'paquet', 50, 10, 11, 15, 19],
            ],
            'Matériaux de construction' => [
                ['Ciment Portland 50 kg', 'sac', 400, 60, 9.5, 12, 14],
                ['Fer à béton Ø 12 mm (barre 12 m)', 'barre', 250, 40, 7, 9.5, 11],
                ['Tôle ondulée galvanisée 3 m', 'pièce', 180, 30, 8, 11, 13.5],
            ],
            'Équipements de protection' => [
                ['Bottes de sécurité', 'paire', 60, 10, 12, 18, 24],
                ['Gilet réfléchissant haute visibilité', 'pièce', 90, 15, 1.5, 3, 4.5],
                ['Casque de chantier', 'pièce', 70, 10, 2.5, 4.5, 6],
                ['Gants de manutention', 'paire', 4, 20, 0.8, 1.5, 2.5],
            ],
        ];

        $n = 1;
        foreach ($catalog as $categoryName => $products) {
            $category = Category::firstOrCreate(['name' => $categoryName]);
            foreach ($products as [$name, $unit, $qty, $alert, $buy, $min, $max]) {
                $product = Product::firstOrCreate(
                    ['reference' => 'MB-'.str_pad((string) $n++, 4, '0', STR_PAD_LEFT)],
                    ['category_id' => $category->id, 'name' => $name, 'unit' => $unit, 'alert_quantity' => $alert,
                        'purchase_price' => $buy, 'min_price' => $min, 'max_price' => $max, 'quantity' => 0],
                );
                if ($product->wasRecentlyCreated) {
                    $product->moveStock('in', $qty, 'Stock initial', null, null, $buy);
                }
            }
        }
    }
}
