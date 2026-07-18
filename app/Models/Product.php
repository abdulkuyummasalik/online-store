<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'sku',
        'name',
        'description',
        'price',
        'inventory',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'inventory' => 'integer',
    ];

    public function orderItems(): HasMany
    {
        return $table = $this->hasMany(OrderItem::class);
    }
}
