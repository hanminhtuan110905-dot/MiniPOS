<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('branches', function (Blueprint $t) {
            $t->id();
            $t->foreignId('shop_id')->constrained();
            $t->string('name');
            $t->string('address')->nullable();
            $t->string('phone', 25)->nullable();
            $t->timestamps();
        });
        Schema::create('warehouses', function (Blueprint $t) {
            $t->id();
            $t->foreignId('branch_id')->constrained();
            $t->string('name');
            $t->timestamps();
        });
        Schema::create('shop_invites', function (Blueprint $t) {
            $t->id();
            $t->foreignId('shop_id')->constrained();
            $t->string('role', 24);
            $t->string('digest', 64)->unique();
            $t->timestamp('expires_at');
        });
        Schema::create('customers', function (Blueprint $t) {
            $t->id();
            $t->foreignId('shop_id')->constrained();
            $t->string('name', 120);
            $t->string('phone', 20);
            $t->string('address')->nullable();
            $t->string('note')->nullable();
            $t->timestamps();
            $t->unique(['shop_id', 'phone']);
        });
        Schema::table('products', function (Blueprint $t) {
            $t->foreignId('warehouse_id')->nullable()->constrained();
            $t->string('color', 40)->nullable();
            $t->string('size', 32)->nullable();
            $t->unsignedBigInteger('cost')->default(0);
            $t->boolean('active')->default(true);
        });
        Schema::table('orders', function (Blueprint $t) {
            $t->foreignId('branch_id')->nullable()->constrained();
            $t->foreignId('customer_id')->nullable()->constrained();
            $t->foreignId('seller_id')->nullable()->constrained('users');
            $t->string('request_key', 64)->nullable();
            $t->string('fingerprint', 64)->nullable();
            $t->unique(['shop_id', 'request_key']);
            $t->string('address')->nullable();
            $t->string('note')->nullable();
            $t->unsignedBigInteger('discount')->default(0);
            $t->string('discount_reason')->nullable();
            $t->unsignedBigInteger('refunded')->default(0);
            $t->unsignedBigInteger('debt')->default(0);
            $t->index(['shop_id', 'status', 'id']);
        });
        Schema::table('order_items', function (Blueprint $t) {
            $t->string('label', 360)->nullable();
            $t->unsignedBigInteger('cost')->default(0);
            $t->unsignedBigInteger('discount')->default(0);
            $t->unsignedInteger('returned')->default(0);
        });
        Schema::table('stock_movements', function (Blueprint $t) {
            $t->integer('reserved_delta')->default(0);
            $t->unsignedInteger('balance')->nullable();
            $t->unsignedInteger('held')->nullable();
            $t->unsignedBigInteger('unit_cost')->nullable();
        });
        Schema::create('order_events', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->constrained();
            $t->foreignId('user_id')->nullable()->constrained();
            $t->string('action', 40);
            $t->uuid('action_key')->nullable();
            $t->unique(['order_id', 'action_key']);
            $t->string('reason')->nullable();
            $t->timestamp('created_at');
        });
        Schema::create('payments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('shop_id')->constrained();
            $t->foreignId('order_id')->constrained();
            $t->foreignId('user_id')->nullable()->constrained();
            $t->string('method', 24);
            $t->bigInteger('amount');
            $t->timestamp('created_at');
        });

        // Mỗi shop cũ bắt đầu với một điểm bán. Không tính lại tồn từ lịch sử thiếu dữ liệu.
        DB::table('shops')->orderBy('id')->each(function ($shop) {
            $dates = ['created_at' => now(), 'updated_at' => now()];
            $branch = DB::table('branches')->insertGetId(['shop_id' => $shop->id, 'name' => 'Chi nhánh chính'] + $dates);
            $warehouse = DB::table('warehouses')->insertGetId(['branch_id' => $branch, 'name' => 'Kho chính'] + $dates);
            DB::table('products')->where('shop_id', $shop->id)->update(['warehouse_id' => $warehouse]);
            DB::table('orders')->where('shop_id', $shop->id)->update(['branch_id' => $branch]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
        Schema::dropIfExists('order_events');
        Schema::table('stock_movements', fn (Blueprint $t) => $t->dropColumn(['reserved_delta', 'balance', 'held', 'unit_cost']));
        Schema::table('order_items', fn (Blueprint $t) => $t->dropColumn(['label', 'cost', 'discount', 'returned']));
        Schema::table('orders', function (Blueprint $t) {
            $t->dropUnique(['shop_id', 'request_key']);
            $t->dropIndex(['shop_id', 'status', 'id']);
            foreach (['branch_id', 'customer_id', 'seller_id'] as $key) {
                $t->dropConstrainedForeignId($key);
            }
            $t->dropColumn(['request_key', 'fingerprint', 'note', 'address', 'discount', 'discount_reason', 'refunded', 'debt']);
        });
        Schema::table('products', function (Blueprint $t) {
            $t->dropConstrainedForeignId('warehouse_id');
            $t->dropColumn(['color', 'size', 'cost', 'active']);
        });
        foreach (['customers', 'shop_invites', 'warehouses', 'branches'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
