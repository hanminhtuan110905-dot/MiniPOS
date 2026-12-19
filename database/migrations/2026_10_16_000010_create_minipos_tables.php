<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::create('shops',function(Blueprint $t){$t->id();$t->string('name');$t->string('industry')->default('general');$t->timestamps();});
  Schema::create('shop_user',function(Blueprint $t){$t->id();$t->foreignId('shop_id')->constrained()->cascadeOnDelete();$t->foreignId('user_id')->constrained()->cascadeOnDelete();$t->string('role')->default('owner');$t->timestamps();$t->unique(['shop_id','user_id']);});
  Schema::create('products',function(Blueprint $t){$t->id();$t->foreignId('shop_id')->constrained()->cascadeOnDelete();$t->string('name');$t->string('sku');$t->string('category')->nullable();$t->string('unit')->default('cái');$t->unsignedBigInteger('price')->default(0);$t->unsignedInteger('stock_on_hand')->default(0);$t->unsignedInteger('reserved')->default(0);$t->timestamps();$t->unique(['shop_id','sku']);});
  Schema::create('orders',function(Blueprint $t){$t->id();$t->foreignId('shop_id')->constrained()->cascadeOnDelete();$t->string('code');$t->string('customer_name');$t->string('customer_phone')->nullable();$t->string('channel')->default('manual');$t->string('payment_method')->default('cod');$t->string('payment_status')->default('unpaid');$t->string('status')->default('awaiting_confirmation');$t->unsignedBigInteger('total')->default(0);$t->timestamps();$t->unique(['shop_id','code']);});
  Schema::create('order_items',function(Blueprint $t){$t->id();$t->foreignId('order_id')->constrained()->cascadeOnDelete();$t->foreignId('product_id')->constrained()->restrictOnDelete();$t->unsignedInteger('quantity');$t->unsignedBigInteger('unit_price');$t->timestamps();});
  Schema::create('stock_movements',function(Blueprint $t){$t->id();$t->foreignId('shop_id')->constrained()->cascadeOnDelete();$t->foreignId('product_id')->constrained()->restrictOnDelete();$t->foreignId('order_id')->nullable()->constrained()->nullOnDelete();$t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();$t->string('type');$t->integer('quantity');$t->text('note')->nullable();$t->timestamps();});
 }
 public function down():void {foreach(['stock_movements','order_items','orders','products','shop_user','shops'] as $table)Schema::dropIfExists($table);}
};
