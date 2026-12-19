<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Product extends Model {
 protected $fillable=['shop_id','name','sku','category','unit','price','stock_on_hand','reserved'];
 protected function casts(): array{return ['price'=>'integer','stock_on_hand'=>'integer','reserved'=>'integer'];}
 public function shop(){return $this->belongsTo(Shop::class);}
 public function getAvailableAttribute(): int{return $this->stock_on_hand-$this->reserved;}
}
