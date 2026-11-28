<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Product;
use App\Models\Category;

class ProductSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        //
        $category_clavier=Category::where('name','Claviers')->first();
        $category_souris=Category::where('name','Souris')->first();
        $category_ecran=Category::where('name','Ecrans')->first();
        $products=[
            ['name'=>'Clavier Logitech','price'=>50,'category_id'=>$category_clavier->id],
            ['name'=>'Clavier Razer','price'=>100,'category_id'=>$category_clavier->id],
            ['name'=>'Souris Logitech','price'=>30,'category_id'=>$category_souris->id],
            ['name'=>'Souris Razer','price'=>80,'category_id'=>$category_souris->id],
            ['name'=>'Ecran Samsung','price'=>200,'category_id'=>$category_ecran->id],
            ['name'=>'Ecran LG','price'=>250,'category_id'=>$category_ecran->id],
        ];
        foreach($products as $product){
            Product::create($product);
        }
    }
}
