<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    public const STATES = ['awaiting_confirmation' => 'Chờ xác nhận', 'ready' => 'Chờ xuất kho', 'dispatched' => 'Đã xuất kho', 'completed' => 'Hoàn thành', 'cancelled' => 'Đã hủy', 'returned' => 'Đã trả hàng'];

    public const METHODS = ['cash' => 'Tiền mặt', 'transfer' => 'Chuyển khoản', 'card' => 'Thẻ', 'wallet' => 'Ví điện tử', 'cod' => 'COD', 'split' => 'Kết hợp', 'credit' => 'Ghi nợ'];

    public const PAY = ['unpaid' => 'Chưa thu', 'paid_manual' => 'Đã thu', 'paid' => 'Đã thu', 'debt' => 'Còn nợ', 'refunded' => 'Đã hoàn tiền', 'cancelled' => 'Đã hủy'];

    protected $guarded = ['id'];

    protected $attributes = ['refunded' => 0, 'debt' => 0, 'discount' => 0];

    protected function casts(): array
    {
        return ['total' => 'integer', 'discount' => 'integer', 'refunded' => 'integer', 'debt' => 'integer'];
    }

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function getNetAttribute(): int
    {
        return $this->total - $this->refunded;
    }
}
