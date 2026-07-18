<?php

namespace App\Http\Requests;

class StoreProductRequest extends BaseApiRequest
{
    public function rules(): array
    {
        return [
            'sku' => ['required', 'string', 'max:100', 'unique:products,sku'],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'price' => ['required', 'numeric', 'min:0'],
            'inventory' => ['required', 'integer', 'min:0'],
        ];
    }

    public function messages(): array
    {
        return [
            'sku.required' => 'SKU wajib diisi.',
            'sku.unique' => 'SKU sudah digunakan.',
            'name.required' => 'Nama wajib diisi.',
            'price.required' => 'Harga wajib diisi.',
            'price.numeric' => 'Harga wajib berupa angka.',
            'price.min' => 'Harga tidak boleh kurang dari 0.',
            'inventory.required' => 'Inventory wajib diisi.',
            'inventory.integer' => 'Inventory wajib berupa angka bulat.',
            'inventory.min' => 'Inventory minimal 0.',
        ];
    }
}
