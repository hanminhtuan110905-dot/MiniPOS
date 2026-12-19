<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    protected $fillable = ['shop_id', 'warehouse_id', 'name', 'sku', 'category', 'color', 'size', 'unit', 'price', 'cost', 'stock_on_hand', 'reserved', 'active'];

    protected $attributes = ['stock_on_hand' => 0, 'reserved' => 0, 'cost' => 0, 'active' => true];

    protected function casts(): array
    {
        return ['price' => 'integer', 'stock_on_hand' => 'integer', 'reserved' => 'integer', 'cost' => 'integer', 'active' => 'boolean'];
    }

    public function shop()
    {
        return $this->belongsTo(Shop::class);
    }

    public function getAvailableAttribute(): int
    {
        return $this->stock_on_hand - $this->reserved;
    }

    public function getLabelAttribute(): string
    {
        return implode(' · ', array_filter([$this->name, $this->color, $this->size], fn ($v) => filled($v)));
    }
}
