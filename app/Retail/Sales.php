<?php

namespace App\Retail;

use App\Models\Order;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class Sales
{
    public function __construct(private Store $s) {}

    private function requireThat(bool $valid, string $message): void
    {
        if (! $valid) {
            throw ValidationException::withMessages(['order' => $message]);
        }
    }

    private function event(Order $o, string $action, ?string $reason = null, ?string $key = null): void
    {
        DB::table('order_events')->insert(['order_id' => $o->id, 'user_id' => $this->s->user->id, 'action' => $action, 'action_key' => $key, 'reason' => $reason, 'created_at' => now()]);
    }

    private function payment(Order $o, string $method, int $amount): void
    {
        if ($amount !== 0) {
            DB::table('payments')->insert(['shop_id' => $this->s->id, 'order_id' => $o->id, 'user_id' => $this->s->user->id, 'method' => $method, 'amount' => $amount, 'created_at' => now()]);
        }
    }

    private function duplicate(array $v, string $hash): ?Order
    {
        if (empty($v['request_key'])) {
            return null;
        }
        $old = $this->s->orders()->where('request_key', $v['request_key'])->first();
        if ($old) {
            $this->requireThat($old->fingerprint === $hash, 'Mã yêu cầu đã được sử dụng. Vui lòng mở hóa đơn mới.');
        }

        return $old;
    }

    public function create(array $v): Order
    {
        $s = $this->s;
        $s->check('sell');
        $hash = hash('sha256', json_encode([$s->user->id, $v], JSON_THROW_ON_ERROR));
        if ($old = $this->duplicate($v, $hash)) {
            return $old;
        }
        try {
            return DB::transaction(function () use ($v, $s, $hash) {
                $cod = $v['payment_method'] === 'cod';
                $lines = collect($v['lines'])->keyBy(fn ($l) => (int) $l['product_id']);
                $this->requireThat($lines->count() === count($v['lines']), 'Hãy gộp các dòng trùng mã hàng.');
                // Khóa theo cùng thứ tự, đọc lại giá và số dư trên máy chủ.
                $goods = $s->products()->whereIn('id', $lines->keys())->orderBy('id')->lockForUpdate()->get();
                abort_unless($goods->count() === $lines->count(), 404);
                if ($old = $this->duplicate($v, $hash)) {
                    return $old;
                }
                $subtotal = 0;
                foreach ($goods as $p) {
                    $line = $lines[$p->id];
                    $this->requireThat($p->active && $p->available >= $line['quantity'], "{$p->sku} không đủ hàng hoặc đã ngừng bán.");
                    $this->requireThat(! isset($line['price']) || $p->price === (int) $line['price'], "Giá {$p->sku} đã thay đổi. Tải lại giỏ trước khi bán.");
                    $subtotal += $line['quantity'] * $p->price;
                }
                $this->requireThat($subtotal > 0 && $subtotal <= 100000000000, 'Tổng hóa đơn phải lớn hơn 0 và tối đa 100 tỷ đồng.');
                $discount = (int) ($v['discount'] ?? 0);
                $this->requireThat($discount < $subtotal && $discount * 100 <= $subtotal * $s->maxDiscount(), 'Mức giảm vượt quyền hoặc vượt giá trị đơn.');
                $this->requireThat(! $discount || filled($v['discount_reason'] ?? null), 'Nhập lý do giảm giá.');
                $total = $subtotal - $discount;

                $customer = null;
                if (! empty($v['customer_id'])) {
                    $customer = $s->customers()->whereKey($v['customer_id'])->firstOrFail();
                } elseif (filled($v['customer_phone'] ?? null)) {
                    $customer = $s->customers()->where('phone', $v['customer_phone'])->first();
                    if (! $customer) {
                        $this->requireThat(filled($v['customer_name'] ?? null), 'Nhập tên khách hàng mới.');
                        $customer = $s->customers()->create(['shop_id' => $s->id, 'phone' => $v['customer_phone'], 'name' => $v['customer_name'], 'address' => $v['address'] ?? null]);
                    }
                }
                $this->requireThat(! $cod || $customer !== null || filled($v['customer_name'] ?? null), 'Đơn COD cần tên khách.');
                $payments = [];
                $debt = 0;
                if (! $cod) {
                    $payments = array_filter(array_map('intval', $v['payments'] ?? [$v['payment_method'] => $total]));
                    $paid = array_sum($payments);
                    $change = max(0, $paid - $total);
                    $this->requireThat($change <= ($payments['cash'] ?? 0), 'Chỉ được trả lại tiền thừa từ tiền mặt.');
                    if ($change) {
                        $payments['cash'] -= $change;
                    }
                    $payments = array_filter($payments);
                    $debt = max(0, $total - $paid);
                    $this->requireThat(! $debt || ($customer && ! empty($v['on_credit'])), 'Chưa đủ tiền. Chọn khách và xác nhận ghi nợ nếu cần.');
                }
                $this->requireThat(! $cod || ! isset($v['payments']) || array_sum($v['payments']) === 0, 'Không nhận thanh toán khi tạo đơn COD.');
                $method = $cod ? 'cod' : (count($payments) > 1 ? 'split' : (array_key_first($payments) ?? 'credit'));
                $o = Order::create([
                    'shop_id' => $s->id, 'branch_id' => $s->branch->id, 'seller_id' => $s->user->id,
                    'code' => ($cod ? 'DH-' : 'HD-').Str::upper(Str::random(10)),
                    'customer_name' => $customer?->name ?? ($v['customer_name'] ?? 'Khách lẻ'),
                    'customer_phone' => $customer?->phone, 'customer_id' => $customer?->id,
                    'address' => $v['address'] ?? $customer?->address, 'channel' => $cod ? 'online' : 'pos', 'note' => $v['note'] ?? null,
                    'payment_method' => $method, 'payment_status' => $cod ? 'unpaid' : ($debt ? 'debt' : 'paid'),
                    'status' => $cod ? 'awaiting_confirmation' : 'completed', 'total' => $total, 'discount' => $discount,
                    'discount_reason' => $v['discount_reason'] ?? null, 'debt' => $debt, 'request_key' => $v['request_key'] ?? null, 'fingerprint' => $hash,
                ]);
                // Phân bổ theo tổng lũy kế để số tiền hoàn từng phần khớp đến đồng cuối.
                $running = $allocated = 0;
                foreach ($goods as $p) {
                    $qty = (int) $lines[$p->id]['quantity'];
                    $running += $qty * $p->price;
                    $target = (int) round($discount * ($running / $subtotal));
                    $o->items()->create(['product_id' => $p->id, 'label' => $p->label, 'quantity' => $qty, 'unit_price' => $p->price, 'cost' => $p->cost, 'discount' => $target - $allocated]);
                    $allocated = $target;
                    if (! $cod) {
                        Inventory::move($s, $p, 'sale', -$qty, 0, $o->id);
                    }
                }
                foreach ($payments as $method => $amount) {
                    $this->payment($o, $method, $amount);
                }
                $this->event($o, $cod ? 'Tạo đơn COD' : 'Bán tại quầy');

                return $o;
            }, 3);
        } catch (UniqueConstraintViolationException $e) {
            if ($old = $this->duplicate($v, $hash)) {
                return $old;
            }
            throw ValidationException::withMessages(['order' => 'Dữ liệu vừa thay đổi. Kiểm tra lại khách hàng và thử lại.']);
        }
    }

    public function transition(int $id, string $action, array $v): Order
    {
        $s = $this->s;
        $s->check(match ($action) {
            'dispatch' => 'stock','return','void' => 'manage',default => 'sell'
        });

        return DB::transaction(function () use ($s, $id, $action, $v) {
            $o = $s->orders()->whereKey($id)->lockForUpdate()->firstOrFail();
            $key = $v['action_key'] ?? null;
            if ($key && DB::table('order_events')->where('order_id', $id)->where('action_key', $key)->exists()) {
                return $o;
            }
            $reason = $v['reason'] ?? null;
            $unpaid = $o->payment_status === 'unpaid';
            $allowed = match ($action) {
                'confirm' => $o->status === 'awaiting_confirmation',
                'dispatch' => $o->status === 'ready',
                'cancel' => in_array($o->status, ['ready', 'awaiting_confirmation']) && ($unpaid || $s->can('manage')),
                'collect' => $o->status === 'dispatched' && $unpaid,
                'settle' => $o->status === 'completed' && $o->debt > 0,
                'return','void' => $o->status === 'completed' && ($action === 'return' || ($o->refunded === 0 && ! $o->items()->where('returned', '>', 0)->exists() && $o->created_at->copy()->timezone('Asia/Ho_Chi_Minh')->isToday())),
                default => false,
            };
            $this->requireThat($allowed, 'Trạng thái đơn đã thay đổi hoặc thao tác không hợp lệ.');
            $labels = ['confirm' => 'Xác nhận và giữ hàng', 'dispatch' => 'Xuất kho', 'cancel' => 'Hủy đơn', 'collect' => 'Đã thu COD', 'settle' => 'Thu nợ', 'return' => 'Trả hàng', 'void' => 'Hủy hóa đơn'];
            if (in_array($action, ['collect', 'settle'])) {
                $amount = $action === 'collect' ? $o->net : (int) ($v['amount'] ?? $o->debt);
                $this->requireThat($amount > 0 && ($action === 'collect' || $amount <= $o->debt), 'Số tiền vượt dư nợ.');
                $this->payment($o, $v['method'] ?? 'transfer', $amount);
                if ($action === 'settle') {
                    $o->debt -= $amount;
                }
                $o->status = 'completed';
                $o->payment_status = $o->debt ? 'debt' : 'paid';
            } else {
                $items = $o->items()->orderBy('product_id')->get();
                $goods = $s->products()->whereIn('id', $items->pluck('product_id'))->orderBy('id')->lockForUpdate()->get()->keyBy('id');
                $refund = 0;
                $returned = 0;
                $allReturned = true;
                foreach ($items as $line) {
                    $p = $goods->get($line->product_id);
                    abort_unless($p, 404);
                    $n = $line->quantity;
                    if ($action === 'confirm') {
                        $this->requireThat($p->active, 'Sản phẩm đã ngừng bán.');
                        Inventory::move($s, $p, 'reserve', 0, $n, $o->id);
                    } elseif ($action === 'dispatch') {
                        Inventory::move($s, $p, 'dispatch', -$n, -$n, $o->id);
                        $line->update(['cost' => $p->cost]);
                    } elseif ($action === 'cancel' && $o->status === 'ready') {
                        Inventory::move($s, $p, 'release', 0, -$n, $o->id, $reason);
                    } elseif (in_array($action, ['return', 'void'])) {
                        $qty = $action === 'void' ? $n : (int) ($v['returns'][$line->id] ?? 0);
                        $this->requireThat($qty + $line->returned <= $n, 'Số lượng trả vượt số còn lại trên hóa đơn.');
                        if ($qty) {
                            $net = $n * $line->unit_price - $line->discount;
                            $refund += intdiv($net * ($qty + $line->returned), $n) - intdiv($net * $line->returned, $n);
                            Inventory::move($s, $p, 'return', $qty, 0, $o->id, $reason, $line->cost);
                            $line->returned += $qty;
                            $line->save();
                            $returned += $qty;
                        }
                        $allReturned = $allReturned && $line->returned === $n;
                    }
                }
                if (in_array($action, ['return', 'void'])) {
                    $this->requireThat($returned > 0 && filled($reason), 'Chọn hàng và nhập lý do trả hoặc hủy.');
                    $offset = min($o->debt, $refund);
                    $o->debt -= $offset;
                    $o->refunded += $refund;
                    $this->payment($o, $v['method'] ?? 'cash', -($refund - $offset));
                    $o->status = $action === 'void' ? 'cancelled' : ($allReturned ? 'returned' : 'completed');
                    $o->payment_status = $allReturned ? 'refunded' : ($o->debt ? 'debt' : 'paid');
                } elseif ($action === 'cancel') {
                    if (! $unpaid) {
                        $this->requireThat(filled($reason), 'Nhập lý do hủy đơn đã thu tiền.');
                        $this->payment($o, 'cash', -$o->net);
                        $o->refunded = $o->total;
                    }
                    $o->status = 'cancelled';
                    $o->payment_status = $unpaid ? 'cancelled' : 'refunded';
                } else {
                    $o->status = $action === 'confirm' ? 'ready' : ($unpaid ? 'dispatched' : 'completed');
                }
            }
            $o->save();
            $this->event($o, $labels[$action], $reason, $key);

            return $o;
        }, 3);
    }
}
