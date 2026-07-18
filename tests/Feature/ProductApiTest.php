<?php

namespace Tests\Feature;

use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductApiTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Pengujian mengambil seluruh daftar produk.
     */
    public function test_can_get_all_products(): void
    {
        Product::factory()->count(3)->create();

        $response = $this->getJson('/api/products');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Daftar produk berhasil diambil.',
            ])
            ->assertJsonCount(3, 'data');
    }

    /**
     * Pengujian membuat produk baru dengan data valid.
     */
    public function test_can_create_product(): void
    {
        $payload = [
            'sku' => 'TEST-SKU-001',
            'name' => 'Test Product',
            'description' => 'A description for test product',
            'price' => 100000.00,
            'inventory' => 50,
        ];

        // Memanggil endpoint POST /api/products
        $response = $this->postJson('/api/products', $payload);

        // Assert response HTTP status 201 Created & struktur JSON
        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
                'message' => 'Produk berhasil dibuat.',
                'data' => [
                    'sku' => 'TEST-SKU-001',
                    'name' => 'Test Product',
                    'price' => 100000,
                    'inventory' => 50,
                ],
            ]);

        // Memastikan data produk tersimpan di database
        $this->assertDatabaseHas('products', [
            'sku' => 'TEST-SKU-001',
            'inventory' => 50,
        ]);
    }

    /**
     * Pengujian kegagalan pembuatan produk dengan data invalid (HTTP 422).
     */
    public function test_cannot_create_product_with_invalid_data(): void
    {
        $response = $this->postJson('/api/products', [
            'sku' => '',
            'price' => 'invalid_price',
            'inventory' => -5,
        ]);

        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
                'message' => 'Validation error',
            ])
            ->assertJsonValidationErrors(['sku', 'name', 'price', 'inventory']);
    }

    /**
     * Pengujian mengambil detail produk berdasarkan ID.
     */
    public function test_can_show_product_detail(): void
    {
        $product = Product::factory()->create();

        $response = $this->getJson("/api/products/{$product->id}");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'id' => $product->id,
                    'sku' => $product->sku,
                ],
            ]);
    }

    /**
     * Pengujian mengambil detail produk yang tidak ditemukan (HTTP 404).
     */
    public function test_returns_404_if_product_not_found(): void
    {
        $response = $this->getJson('/api/products/99999');

        $response->assertStatus(404)
            ->assertJson([
                'success' => false,
                'message' => 'Resource tidak ditemukan.',
            ]);
    }

    /**
     * Pengujian memperbarui data produk.
     */
    public function test_can_update_product(): void
    {
        $product = Product::factory()->create([
            'inventory' => 20,
        ]);

        $response = $this->putJson("/api/products/{$product->id}", [
            'name' => 'Updated Product Name',
            'inventory' => 100,
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'name' => 'Updated Product Name',
                    'inventory' => 100,
                ],
            ]);

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'name' => 'Updated Product Name',
            'inventory' => 100,
        ]);
    }

    /**
     * Pengujian menghapus produk.
     */
    public function test_can_delete_product(): void
    {
        $product = Product::factory()->create();

        $response = $this->deleteJson("/api/products/{$product->id}");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Produk berhasil dihapus.',
            ]);

        $this->assertDatabaseMissing('products', [
            'id' => $product->id,
        ]);
    }
}
