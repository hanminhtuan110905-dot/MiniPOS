<?php

namespace App\Http\Controllers\MiniPos;

use App\Http\Controllers\Controller;
use App\Retail\Store;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class DashboardController extends Controller
{
    public function __invoke(Request $r, Store $s)
    {
        if (! $s->can('manage')) {
            return redirect()->route($s->can('sell') ? 'pos' : 'inventory');
        }
        $today = now('Asia/Ho_Chi_Minh')->startOfDay();
        $span = in_array($r->integer('days'), [7, 14, 30]) ? $r->integer('days') : 7;
        $start = $today->copy()->subDays($span - 1)->utc();
        $days = [];
        for ($i = 1 - $span; $i <= 0; $i++) {
            $days[$today->copy()->addDays($i)->format('d/m')] = ['pos' => 0, 'online' => 0];
        }
        // Thu thực tế theo ngày nhận tiền, hoàn tiền hiển thị riêng.
        $money = $s->orders()->join('payments as p', 'orders.id', '=', 'p.order_id')
            ->where('p.shop_id', $s->id)->where('p.created_at', '>=', $start)
            ->select('orders.channel', 'p.amount', 'p.created_at')->toBase()->cursor();
        $received = $refund = 0;
        foreach ($money as $row) {
            $day = Carbon::parse($row->created_at)->timezone('Asia/Ho_Chi_Minh')->format('d/m');
            if ($row->amount < 0) {
                $refund -= $row->amount;
            } else {
                $days[$day][$row->channel === 'online' ? 'online' : 'pos'] += $row->amount;
                $received += $row->amount;
            }
        }
        $peak = max(1, ...array_values(array_map('array_sum', $days)));
        $recent = $s->orders()->latest('id')->limit(7)->get();
        $pending = $s->orders()->selectRaw('status,count(*) as n')->groupBy('status')->pluck('n', 'status');
        $count = $s->orders()->where('created_at', '>=', $start)->where('status', '!=', 'cancelled')->count();
        $low = $s->products()->where('active', true)->whereRaw('stock_on_hand - reserved <= 5')->orderByRaw('stock_on_hand - reserved')->limit(6)->get();
        $n = $s->products()->count();

        return view('minipos.dashboard', compact('days', 'span', 'received', 'refund', 'peak', 'recent', 'pending', 'low', 'count', 'n'));
    }
}
