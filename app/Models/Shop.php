<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Shop extends Model {
 protected $fillable=['name','industry'];
 public function users(){return $this->belongsToMany(User::class)->withPivot('role')->withTimestamps();}
 public function products(){return $this->hasMany(Product::class);}
 public function orders(){return $this->hasMany(Order::class);}
}
