<?php

namespace App\Http\Controllers\MiniPos;

use App\Http\Controllers\Controller;
use App\Retail\Store;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class DashboardController extends Controller
{
    private const ZONE = 'Asia/Ho_Chi_Minh';

    public function __invoke(Request $r, Store $s)
    {
        if (! $s->can('manage')) {
            return redirect()->route($s->can('sell') ? 'pos' : 'inventory');
        }

        $today = now(self::ZONE)->startOfDay();
        $span = in_array($r->integer('days'), [1, 7, 14, 30]) ? $r->integer('days') : 7;
        $first = $today->copy()->subDays($span - 1);
        $start = $first->copy()->utc();
        $end = $today->copy()->addDay()->utc();
        $days = [];
        for ($i = 0; $i < $span; $i++) {
            $days[$first->copy()->addDays($i)->format('d/m')] = ['pos' => 0, 'online' => 0, 'other' => 0];
        }

        $empty = ['orders' => 0, 'received' => 0, 'refund' => 0, 'net' => 0];
        $channels = ['pos' => $empty, 'online' => $empty];
        $names = ['pos' => 'Tại quầy', 'online' => 'Giao hàng', 'other' => 'Khác'];
        $newOrders = $s->orders()->where('created_at', '>=', $start)->where('created_at', '<', $end)
            ->where('status', '!=', 'cancelled')->selectRaw('channel, count(*) as n')->groupBy('channel')->get();
        foreach ($newOrders as $row) {
            $key = isset($names[$row->channel]) ? $row->channel : 'other';
            $channels[$key] ??= $empty;
            $channels[$key]['orders'] += $row->n;
        }

        // Tính theo ngày nhận hoặc hoàn tiền, kể cả khi đơn được lập trong kỳ trước.
        $payments = $s->orders()->join('payments as p', 'orders.id', '=', 'p.order_id')
            ->where('p.shop_id', $s->id)->where('p.created_at', '>=', $start)->where('p.created_at', '<', $end)
            ->select('orders.channel', 'p.amount', 'p.created_at', 'p.method')->toBase()->cursor();
        $methods = [];
        foreach ($payments as $row) {
            $day = Carbon::parse($row->created_at)->timezone(self::ZONE)->format('d/m');
            $key = isset($names[$row->channel]) ? $row->channel : 'other';
            $channels[$key] ??= $empty;
            $methods[$row->method] ??= 0;
            $methods[$row->method] += $row->amount;
            if ($row->amount < 0) {
                $channels[$key]['refund'] -= $row->amount;
            } else {
                $days[$day][$key] += $row->amount;
                $channels[$key]['received'] += $row->amount;
            }
            $channels[$key]['net'] += $row->amount;
        }
        $total = [];
        foreach ($empty as $col => $zero) {
            $total[$col] = array_sum(array_column($channels, $col));
        }
        $volumes = array_map('array_sum', $days);
        // Làm tròn vạch chia theo bậc tiền, ví dụ 3.547.000 sẽ lên mức 3.600.000.
        $step = max(1, max($volumes) / 4);
        $unit = 10 ** floor(log10($step));
        $peak = 4 * ceil($step / $unit) * $unit;
        $showChart = count(array_filter($volumes)) > 1;

        $recent = $s->orders()->latest('id')->limit(8)->get();
        $pending = $s->orders()->selectRaw('status,count(*) as n')->groupBy('status')->pluck('n', 'status');
        $owing = $s->orders()->where('payment_status', 'debt')->count();
        $stock = $s->products()->where('active', true);
        $stockTotals = (clone $stock)->selectRaw('count(*) as n, sum(stock_on_hand) as physical, sum(reserved) as held')->first();
        $low = (clone $stock)->whereRaw('stock_on_hand - reserved <= 5')->orderByRaw('stock_on_hand - reserved')->limit(5)->get();
        // Xếp hạng theo số lượng còn lại sau trả của các đơn hoàn thành lập trong kỳ.
        $popular = $s->orders()->where('orders.status', 'completed')
            ->where('orders.created_at', '>=', $start)->where('orders.created_at', '<', $end)
            ->join('order_items as i', 'i.order_id', '=', 'orders.id')
            ->join('products as p', 'p.id', '=', 'i.product_id')->where('p.shop_id', $s->id)
            ->selectRaw('p.id, p.name, p.sku, p.color, p.size, sum(i.quantity - i.returned) as sold')
            ->groupBy('p.id', 'p.name', 'p.sku', 'p.color', 'p.size')->havingRaw('sum(i.quantity - i.returned) > 0')
            ->orderByDesc('sold')->orderBy('p.id')->limit(5)->toBase()->get();

        return view('minipos.dashboard', compact('days', 'span', 'first', 'today', 'channels', 'total', 'names', 'methods',
            'showChart', 'peak', 'recent', 'pending', 'owing', 'stockTotals', 'low', 'popular'));
    }
}
