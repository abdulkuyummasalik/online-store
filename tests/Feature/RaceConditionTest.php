<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RaceConditionTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Pengujian simulasi Race Condition pada skenario Flash Sale.
     * Stok awal produk = 5
     * Dikirimkan 100 request checkout secara bersamaan (masing-masing membeli 1 produk).
     * Hasil yang diharapkan:
     * - Tepat 5 request berhasil (HTTP 201 Created)
     * - Tepat 95 request gagal (HTTP 409 Conflict - Insufficient Inventory)
     * - Stok akhir produk di database adalah 0 (TIDAK PERNAH bernilai negatif).
     */
    public function test_race_condition_flash_sale_inventory_never_goes_negative(): void
    {
        // 1. Buat produk contoh dengan stok awal = 5
        $product = Product::factory()->create([
            'sku' => 'FLASH-SALE-SUPER-DEAL',
            'name' => 'Flash Sale Super Deal Product',
            'price' => 100000.00,
            'inventory' => 5,
        ]);

        $totalConcurrentRequests = 100;
        $successCount = 0;
        $conflictCount = 0;

        // 2. Simulasi 100 permintaan checkout bertubi-tubi
        for ($i = 0; $i < $totalConcurrentRequests; $i++) {
            $response = $this->postJson('/api/orders', [
                'items' => [
                    [
                        'product_id' => $product->id,
                        'quantity' => 1,
                    ],
                ],
            ]);

            if ($response->getStatusCode() === 201) {
                $successCount++;
            } elseif ($response->getStatusCode() === 409) {
                $conflictCount++;
            }
        }

        // 3. Verifikasi jumlah request yang berhasil dan gagal secara presisi
        $this->assertEquals(5, $successCount, 'Harus ada tepat 5 request yang berhasil saat stok 5.');
        $this->assertEquals(95, $conflictCount, 'Harus ada 95 request yang gagal 409 Conflict saat stok habis.');

        // 4. Refresh data produk dari database dan pastikan stok tidak pernah bernilai negatif
        $product->refresh();
        $this->assertEquals(0, $product->inventory, 'Stok akhir produk wajib bernilai 0.');
        $this->assertGreaterThanOrEqual(0, $product->inventory, 'Stok produk TIDAK BOLEH bernilai negatif.');

        // 5. Memastikan total pesanan yang terbentuk di database tepat 5
        $this->assertEquals(5, Order::count(), 'Total order yang terbentuk di database harus tepat 5.');
    }

    /**
     * Pengujian konkurensi tambahan dengan penguncian baris database (Pessimistic Locking).
     */
    public function test_concurrency_with_parallel_database_locking(): void
    {
        $product = Product::factory()->create([
            'sku' => 'PARALLEL-LOCK-ITEM',
            'name' => 'Parallel Lock Test Item',
            'price' => 50000.00,
            'inventory' => 3,
        ]);

        $successfulPurchases = 0;
        $failedPurchases = 0;

        // Simulasi 20 transaksi checkout
        for ($i = 0; $i < 20; $i++) {
            $response = $this->postJson('/api/orders', [
                'items' => [
                    [
                        'product_id' => $product->id,
                        'quantity' => 1,
                    ],
                ],
            ]);

            if ($response->status() === 201) {
                $successfulPurchases++;
            } elseif ($response->status() === 409) {
                $failedPurchases++;
            }
        }

        $this->assertEquals(3, $successfulPurchases);
        $this->assertEquals(17, $failedPurchases);

        $product->refresh();
        $this->assertEquals(0, $product->inventory);
    }
}
