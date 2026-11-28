<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductSpecification;
use Illuminate\Database\Seeder;

class SmartPcStoreSeeder extends Seeder
{
    public function run(): void
    {
        $laptopCat = Category::firstOrCreate(
            ['name' => 'PC Portables'],
            ['description' => 'Ordinateurs portables pour programmation, bureautique et gaming.']
        );

        $componentCat = Category::firstOrCreate(
            ['name' => 'Composants'],
            ['description' => 'Cartes graphiques, SSD, RAM et processeurs.']
        );

        $lenovo = Brand::firstOrCreate(['name' => 'Lenovo'], ['description' => 'PC portables et stations de travail']);
        $asus = Brand::firstOrCreate(['name' => 'ASUS'], ['description' => 'Gaming et composants PC']);
        $samsung = Brand::firstOrCreate(['name' => 'Samsung'], ['description' => 'Stockage SSD et écrans']);

        $productsData = [
            [
                'sku' => 'SPC-LEN-LOQ-16',
                'name' => 'Lenovo LOQ 15 Gaming & Dev',
                'product_type' => 'laptop',
                'description' => 'PC portable idéal pour la programmation, le développement et le gaming fluide.',
                'price' => 2350.000,
                'stock' => 8,
                'status' => true,
                'category_id' => $laptopCat->id,
                'brand_id' => $lenovo->id,
                'specs' => [
                    ['CPU', 'Intel Core i5-13420H', null],
                    ['RAM', '16', 'Go'],
                    ['Storage', '1024', 'Go SSD'],
                    ['GPU', 'NVIDIA RTX 4050', '6 Go'],
                ],
            ],
            [
                'sku' => 'SPC-ASU-TUF-16',
                'name' => 'ASUS TUF Gaming A15',
                'product_type' => 'laptop',
                'description' => 'Portable performant pour jeux vidéo, compilation et multitâche.',
                'price' => 2490.000,
                'stock' => 5,
                'status' => true,
                'category_id' => $laptopCat->id,
                'brand_id' => $asus->id,
                'specs' => [
                    ['CPU', 'AMD Ryzen 7 7735HS', null],
                    ['RAM', '16', 'Go'],
                    ['Storage', '1024', 'Go SSD'],
                    ['GPU', 'NVIDIA RTX 4060', '8 Go'],
                ],
            ],
            [
                'sku' => 'SPC-SAM-990PRO-1TB',
                'name' => 'Samsung 990 PRO NVMe',
                'product_type' => 'component',
                'description' => 'SSD interne haute vitesse pour systèmes et projets lourds.',
                'price' => 340.000,
                'stock' => 15,
                'status' => true,
                'category_id' => $componentCat->id,
                'brand_id' => $samsung->id,
                'specs' => [
                    ['Storage', '1024', 'Go SSD'],
                    ['Interface', 'PCIe 4.0 x4 NVMe', null],
                ],
            ],
        ];

        foreach ($productsData as $item) {
            $specs = $item['specs'];
            unset($item['specs']);

            $product = Product::updateOrCreate(
                ['sku' => $item['sku']],
                $item
            );

            $product->specifications()->delete();
            foreach ($specs as [$name, $value, $unit]) {
                ProductSpecification::create([
                    'product_id' => $product->id,
                    'specification_name' => $name,
                    'specification_value' => $value,
                    'specification_unit' => $unit,
                ]);
            }
        }
    }
}