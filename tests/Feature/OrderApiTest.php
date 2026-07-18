<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_create_order_successfully_and_inventory_decrements(): void
    {
        $product1 = Product::factory()->create([
            'price' => 100000.00,
            'inventory' => 10,
        ]);

        $product2 = Product::factory()->create([
            'price' => 50000.00,
            'inventory' => 5,
        ]);

        $payload = [
            'items' => [
                [
                    'product_id' => $product1->id,
                    'quantity' => 2,
                ],
                [
                    'product_id' => $product2->id,
                    'quantity' => 3,
                ],
            ],
        ];

        $response = $this->postJson('/api/orders', $payload);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
                'message' => 'Order berhasil dibuat.',
                'data' => [
                    'total_price' => 350000.00, // (2 * 100k) + (3 * 50k) = 350k
                ],
            ]);

        // Assert inventory decremented correctly
        $this->assertDatabaseHas('products', [
            'id' => $product1->id,
            'inventory' => 8,
        ]);

        $this->assertDatabaseHas('products', [
            'id' => $product2->id,
            'inventory' => 2,
        ]);

        // Assert Order and OrderItems exist
        $this->assertDatabaseHas('orders', [
            'total_price' => 350000.00,
        ]);

        $this->assertDatabaseCount('order_items', 2);
    }

    public function test_cannot_create_order_without_items(): void
    {
        $response = $this->postJson('/api/orders', [
            'items' => [],
        ]);

        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
                'message' => 'Validation error',
            ])
            ->assertJsonValidationErrors(['items']);
    }

    public function test_cannot_create_order_with_invalid_quantity(): void
    {
        $product = Product::factory()->create(['inventory' => 10]);

        $response = $this->postJson('/api/orders', [
            'items' => [
                [
                    'product_id' => $product->id,
                    'quantity' => 0,
                ],
            ],
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['items.0.quantity']);
    }

    public function test_cannot_create_order_if_inventory_is_insufficient(): void
    {
        $product = Product::factory()->create([
            'sku' => 'FLASH-SALE-ITEM',
            'name' => 'Flash Sale Item',
            'inventory' => 2,
        ]);

        $payload = [
            'items' => [
                [
                    'product_id' => $product->id,
                    'quantity' => 5, // Requesting more than available inventory
                ],
            ],
        ];

        $response = $this->postJson('/api/orders', $payload);

        $response->assertStatus(409)
            ->assertJson([
                'success' => false,
            ]);

        // Ensure inventory was NOT reduced
        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'inventory' => 2,
        ]);

        // Ensure no order was created
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_can_list_and_show_orders(): void
    {
        $product = Product::factory()->create(['inventory' => 10]);

        $this->postJson('/api/orders', [
            'items' => [
                ['product_id' => $product->id, 'quantity' => 1],
            ],
        ]);

        $order = Order::first();

        $listResponse = $this->getJson('/api/orders');
        $listResponse->assertStatus(200)
            ->assertJsonCount(1, 'data');

        $showResponse = $this->getJson("/api/orders/{$order->id}");
        $showResponse->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'id' => $order->id,
                ],
            ]);
    }
}
