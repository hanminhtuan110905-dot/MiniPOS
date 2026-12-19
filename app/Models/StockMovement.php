<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StockMovement extends Model
{
    protected $fillable = ['shop_id', 'product_id', 'order_id', 'user_id', 'type', 'quantity', 'note', 'balance', 'held', 'reserved_delta', 'unit_cost'];
}
