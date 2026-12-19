<?php

namespace App\Http\Controllers\MiniPos;

use App\Http\Controllers\Controller;
use App\Retail\Sales;
use App\Retail\Store;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    public function pos(Store $s)
    {
        $s->check('sell');

        $groups = $s->products()->where('active', true)->whereColumn('stock_on_hand', '>', 'reserved')
            ->whereNotNull('category')->where('category', '!=', '')->distinct()->orderBy('category')->pluck('category');

        return view('minipos.pos', compact('groups'));
    }

    public function index(Request $r, Store $s, ?string $queue = null)
    {
        $r->validate([
            'from' => 'nullable|date_format:Y-m-d',
            'to' => ['nullable', 'date_format:Y-m-d', Rule::when($r->filled('from'), 'after_or_equal:from')],
        ], ['to.after_or_equal' => 'Ngày kết thúc phải từ ngày bắt đầu trở đi.']);
        $q = $s->orders()->with('items');
        if ($r->filled('from')) {
            $q->where('created_at', '>=', $r->date('from', '!Y-m-d', 'Asia/Ho_Chi_Minh')->utc());
        }
        if ($r->filled('to')) {
            $q->where('created_at', '<', $r->date('to', '!Y-m-d', 'Asia/Ho_Chi_Minh')->addDay()->utc());
        }
        $status = ['a' => 'ready', 'b' => 'awaiting_confirmation'][$queue] ?? $r->query('status');
        if ($r->filled('pay')) {
            $q->where('payment_status', $r->string('pay')->toString());
        }
        if (in_array($r->query('channel'), ['pos', 'online'], true)) {
            $q->where('channel', $r->query('channel'));
        }
        if ($r->filled('customer')) {
            $q->where('customer_id', $r->integer('customer'));
        }
        if ($r->filled('q')) {
            $term = '%'.$r->string('q')->trim().'%';
            $q->where(fn ($b) => $b->where('code', 'like', $term)->orWhere('customer_name', 'like', $term)->orWhere('customer_phone', 'like', $term));
        }

        $counts = (clone $q)->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status');

        if ($status) {
            $q->where('status', $status);
        }
        $orders = $q->latest('id')->paginate(25)->withQueryString();

        return view('minipos.orders', compact('orders', 'status', 'counts'));
    }

    public function show(Store $s, int $order)
    {
        $o = $s->orders()->with('items.product')->findOrFail($order);
        $events = DB::table('order_events as e')->leftJoin('users as u', 'u.id', '=', 'e.user_id')->select('e.*', 'u.name')->where('order_id', $o->id)->orderBy('e.id')->get();
        $payments = DB::table('payments')->where('shop_id', $s->id)->where('order_id', $o->id)->orderBy('id')->get();

        return view('minipos.receipt', compact('o', 'events', 'payments'));
    }

    public function store(Request $r, Sales $sales)
    {
        $legacy = ! $r->has('lines') && $r->has('product_id');
        if ($legacy) {
            $r->merge(['lines' => [$r->only('product_id', 'quantity')]]);
        }
        $v = $r->validate([
            'lines' => 'required|array|min:1|max:100', 'lines.*' => 'array:product_id,quantity,price',
            'lines.*.product_id' => 'required|integer|min:1|distinct', 'lines.*.quantity' => 'required|integer|between:1,10000',
            'lines.*.price' => 'sometimes|integer|min:0',
            'customer_id' => 'nullable|integer', 'customer_name' => 'nullable|string|max:120',
            'customer_phone' => ['nullable', 'regex:/^[0-9]{8,15}$/', Rule::requiredIf(! $legacy && $r->input('payment_method') === 'cod' && ! $r->filled('customer_id'))], 'address' => 'nullable|string|max:255',
            'request_key' => ($legacy ? 'sometimes' : 'required').'|uuid', 'note' => 'nullable|string|max:255',
            'payment_method' => 'required|in:cash,cod,transfer,card,wallet',
            'payments' => 'sometimes|array:cash,transfer,card,wallet', 'payments.*' => 'integer|between:0,100000000000',
            'on_credit' => 'sometimes|boolean', 'discount' => 'nullable|integer|between:0,100000000000', 'discount_reason' => 'nullable|string|max:150',
        ], ['customer_phone.regex' => 'Số điện thoại cần từ 8 đến 15 chữ số.']);
        $o = $sales->create($v);
        if ($r->expectsJson()) {
            return response()->json(['code' => $o->code, 'url' => route('orders.show', $o->id), 'id' => $o->id]);
        }

        return redirect()->route('orders.show', $o->id)->with('ok', 'Đã tạo đơn '.$o->code);
    }

    public function change(Request $r, Sales $sales, int $order, string $action)
    {
        $v = $r->validate(['action_key' => 'sometimes|uuid', 'reason' => 'nullable|string|max:240', 'method' => 'sometimes|in:cash,transfer,card,wallet',
            'returns' => 'sometimes|array|max:100', 'returns.*' => 'nullable|integer|min:0|max:10000', 'amount' => 'sometimes|integer|min:1']);
        $sales->transition($order, $action, $v);

        return back()->with('ok', 'Đã cập nhật đơn hàng.');
    }
}
