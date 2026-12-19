<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Order extends Model {
 protected $fillable=['shop_id','code','customer_name','customer_phone','channel','payment_method','payment_status','status','total'];
 protected function casts(): array{return ['total'=>'integer'];}
 public function items(){return $this->hasMany(OrderItem::class);}
}
