<?php

namespace App\Http\Controllers\MiniPos;

use App\Http\Controllers\Controller;
use App\Retail\Store;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CustomerController extends Controller
{
    public function index(Request $r, Store $s)
    {
        $s->check('sell');
        $q = $s->customers();
        if ($r->filled('q')) {
            $term = '%'.$r->string('q')->trim().'%';
            $q->where(fn ($b) => $b->where('name', 'like', $term)->orWhere('phone', 'like', $term));
        }
        if ($r->expectsJson()) {
            return $q->limit(10)->get(['id', 'name', 'phone', 'address']);
        }
        $q->withCount('orders')->withSum('orders', 'debt');
        if ($r->boolean('debt')) {
            $q->whereHas('orders', fn ($b) => $b->where('debt', '>', 0));
        }

        return view('minipos.customers', ['customers' => $q->latest('id')->paginate(25)->withQueryString()]);
    }

    public function save(Request $r, Store $s, ?int $id = null)
    {
        $s->check('sell');
        $c = $id ? $s->customers()->findOrFail($id) : null;
        $v = $r->validate(['name' => 'required|string|max:120', 'phone' => ['required', 'regex:/^[0-9]{8,15}$/', Rule::unique('customers')->where('shop_id', $s->id)->ignore($c?->id)], 'address' => 'nullable|string|max:255', 'note' => 'nullable|string|max:255'], ['phone.unique' => 'Số điện thoại đã có trong danh sách khách.', 'phone.regex' => 'Số điện thoại cần từ 8 đến 15 chữ số.']);
        if ($c) {
            $c->update($v);
        } else {
            $s->customers()->create($v + ['shop_id' => $s->id]);
        }

        return back()->with('ok', 'Đã lưu hồ sơ khách hàng.');
    }
}
