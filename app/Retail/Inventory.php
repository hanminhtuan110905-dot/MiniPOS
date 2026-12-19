<?php

namespace App\Retail;

use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Validation\ValidationException;

final class Inventory
{
    // Gọi trong giao dịch, sau khi khóa dòng sản phẩm hoặc vừa tạo dòng mới.
    public static function move(Store $s, Product $p, string $type, int $units, int $held = 0, ?int $order = null, ?string $note = null, ?int $cost = null): void
    {
        $balance = $p->stock_on_hand + $units;
        $reserved = $p->reserved + $held;
        if ($balance < $reserved || $reserved < 0 || $balance > 100000000) {
            throw ValidationException::withMessages(['stock' => "{$p->sku} chỉ còn {$p->available} có thể bán. Kiểm tra lại số lượng."]);
        }
        if ($units > 0 && $cost !== null) {
            $p->cost = (int) round(($p->stock_on_hand * $p->cost + $units * $cost) / $balance);
        }
        $p->stock_on_hand = $balance;
        $p->reserved = $reserved;
        $p->save();
        StockMovement::create([
            'shop_id' => $s->id, 'product_id' => $p->id, 'user_id' => $s->user->id, 'type' => $type,
            'order_id' => $order, 'quantity' => $units, 'reserved_delta' => $held, 'balance' => $balance,
            'held' => $reserved, 'unit_cost' => $cost ?? $p->cost, 'note' => $note,
        ]);
    }
}
