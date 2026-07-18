<?php

namespace App\Http\Requests;

class StoreOrderRequest extends BaseApiRequest
{
    public function rules(): array
    {
        return [
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
        ];
    }

    public function messages(): array
    {
        return [
            'items.required' => 'Order wajib memiliki minimal satu item.',
            'items.array' => 'Format items harus berupa list / array.',
            'items.min' => 'Order wajib memiliki minimal satu item.',
            'items.*.product_id.required' => 'Product ID wajib diisi.',
            'items.*.product_id.integer' => 'Product ID harus berupa angka.',
            'items.*.product_id.exists' => 'Product tidak ditemukan.',
            'items.*.quantity.required' => 'Quantity item wajib diisi.',
            'items.*.quantity.integer' => 'Quantity item harus berupa angka.',
            'items.*.quantity.min' => 'Quantity item harus lebih dari 0.',
        ];
    }
}
