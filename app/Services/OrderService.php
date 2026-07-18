<?php

namespace App\Services;

use App\Exceptions\InsufficientInventoryException;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class OrderService
{
    /**
     * Mengambil seluruh data transaksi pesanan beserta item produknya.
     */
    public function getAllOrders(): Collection
    {
        return Order::with('orderItems.product')->latest()->get();
    }

    /**
     * Mengambil detail transaksi pesanan berdasarkan ID.
     */
    public function getOrderById(int $id): Order
    {
        return Order::with('orderItems.product')->findOrFail($id);
    }

    /**
     * Membuat order baru dengan mekanisme Pessimistic Locking untuk mencegah Race Condition (Flash Sale).
     *
     * @param array $itemsData Daftar item produk yang dibeli beserta kuantitasnya
     * @return Order
     * @throws InsufficientInventoryException
     */
    public function createOrder(array $itemsData): Order
    {
        // 1. Kelompokkan dan total kuantitas per product_id jika ada item yang sama dipesan berulang
        $requestedQuantities = [];
        foreach ($itemsData as $item) {
            $productId = (int) $item['product_id'];
            $quantity = (int) $item['quantity'];
            if (!isset($requestedQuantities[$productId])) {
                $requestedQuantities[$productId] = 0;
            }
            $requestedQuantities[$productId] += $quantity;
        }

        // 2. Urutkan product_id secara ascending untuk mencegah Circular Deadlock antar transaksi paralel
        $productIds = array_keys($requestedQuantities);
        sort($productIds);

        // 3. Eksekusi transaksi database atomic dengan Pessimistic Locking
        return DB::transaction(function () use ($itemsData, $requestedQuantities, $productIds) {
            // Kunci (lock) baris produk menggunakan lockForUpdate()
            // Transaksi lain yang mengakses produk yang sama WAJIB menunggu hingga transaksi ini selesai (Commit/Rollback)
            $products = Product::whereIn('id', $productIds)
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            // 4. Validasi ulang stok inventory setelah lock berhasil didapatkan
            foreach ($requestedQuantities as $productId => $totalRequestedQty) {
                /** @var Product $product */
                $product = $products->get($productId);

                if (!$product) {
                    throw new \Illuminate\Database\Eloquent\ModelNotFoundException("Produk dengan ID {$productId} tidak ditemukan.");
                }

                // Jika stok produk kurang dari kuantitas yang diminta, lempar exception
                // Otomatis men-trigger Database Transaction Rollback
                if ($product->inventory < $totalRequestedQty) {
                    throw new InsufficientInventoryException(
                        $product->name,
                        $product->sku,
                        $product->inventory,
                        $totalRequestedQty
                    );
                }
            }

            // 5. Potong (decrement) stok inventory produk yang sudah di-lock
            foreach ($requestedQuantities as $productId => $totalRequestedQty) {
                /** @var Product $product */
                $product = $products->get($productId);
                $product->decrement('inventory', $totalRequestedQty);
            }

            // 6. Hitung total harga order dan siapkan detail order items
            $totalOrderPrice = 0.0;
            $itemsToCreate = [];

            foreach ($itemsData as $item) {
                $productId = (int) $item['product_id'];
                $quantity = (int) $item['quantity'];
                /** @var Product $product */
                $product = $products->get($productId);

                $itemPrice = (float) $product->price;
                $itemSubtotal = $itemPrice * $quantity;
                $totalOrderPrice += $itemSubtotal;

                $itemsToCreate[] = [
                    'product_id' => $productId,
                    'quantity' => $quantity,
                    'price' => $itemPrice,
                    'subtotal' => $itemSubtotal,
                ];
            }

            // 7. Simpan data header Order
            $order = Order::create([
                'total_price' => $totalOrderPrice,
            ]);

            // 8. Simpan data rincian Order Items
            foreach ($itemsToCreate as $itemData) {
                $order->orderItems()->create($itemData);
            }

            // Return order beserta relasi items dan produk
            return $order->load('orderItems.product');
        });
    }
}
