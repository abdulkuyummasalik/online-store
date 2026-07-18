<?php

namespace App\Exceptions;

use Exception;
use Illuminate\Http\JsonResponse;

class InsufficientInventoryException extends Exception
{
    protected string $productSku;
    protected string $productName;
    protected int $availableInventory;
    protected int $requestedQuantity;

    public function __construct(string $productName, string $productSku, int $availableInventory, int $requestedQuantity)
    {
        $this->productSku = $productSku;
        $this->productName = $productName;
        $this->availableInventory = $availableInventory;
        $this->requestedQuantity = $requestedQuantity;

        $message = "Stok untuk produk '{$productName}' ({$productSku}) tidak mencukupi. Stok tersedia: {$availableInventory}, diminta: {$requestedQuantity}.";
        parent::__construct($message, JsonResponse::HTTP_CONFLICT);
    }

    public function render(): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => $this->getMessage(),
            'errors' => [
                'inventory' => [
                    "Stok tidak mencukupi untuk SKU '{$this->productSku}'."
                ]
            ]
        ], JsonResponse::HTTP_CONFLICT);
    }
}
