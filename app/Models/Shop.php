<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Shop extends Model
{
    protected $fillable = ['name', 'industry'];

    protected static function booted(): void
    {
        static::created(function (Shop $shop) {
            $dates = ['created_at' => now(), 'updated_at' => now()];
            $id = DB::table('branches')->insertGetId(['shop_id' => $shop->id, 'name' => 'Chi nhánh chính'] + $dates);
            DB::table('warehouses')->insert(['branch_id' => $id, 'name' => 'Kho chính'] + $dates);
        });
    }

    public function users()
    {
        return $this->belongsToMany(User::class)->withPivot('role')->withTimestamps();
    }

    public function products()
    {
        return $this->hasMany(Product::class);
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }
}
