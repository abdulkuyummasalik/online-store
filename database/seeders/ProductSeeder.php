<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $products = [
            [
                'sku' => 'LAPTOP-PRO-15',
                'name' => 'Laptop Gaming Pro 15',
                'description' => 'High performance gaming laptop with Intel i7 and RTX 4060',
                'price' => 15000000.00,
                'inventory' => 50,
            ],
            [
                'sku' => 'MOUSE-WIRELESS-X',
                'name' => 'Mouse Wireless Ergonomic',
                'description' => 'Precision wireless mouse with adjustable DPI and silent click',
                'price' => 350000.00,
                'inventory' => 200,
            ],
            [
                'sku' => 'KEYBOARD-MECH-RGB',
                'name' => 'Mechanical Keyboard RGB',
                'description' => 'Mechanical gaming keyboard with tactile blue switches and RGB backlight',
                'price' => 850000.00,
                'inventory' => 100,
            ],
            [
                'sku' => 'MONITOR-4K-27',
                'name' => 'Monitor UltraHD 4K 27 Inch',
                'description' => 'IPS 4K monitor with 144Hz refresh rate and HDR support',
                'price' => 4500000.00,
                'inventory' => 30,
            ],
        ];

        foreach ($products as $productData) {
            Product::updateOrCreate(
                ['sku' => $productData['sku']],
                $productData
            );
        }
    }
}
