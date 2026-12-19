<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Customer extends Model
{
    protected $fillable = ['shop_id', 'name', 'phone', 'address', 'note'];

    public function orders()
    {
        return $this->hasMany(Order::class);
    }
}
