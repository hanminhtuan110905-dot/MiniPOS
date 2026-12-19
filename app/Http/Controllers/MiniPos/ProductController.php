<?php

namespace App\Http\Controllers\MiniPos;

use App\Http\Controllers\Controller;
use App\Models\StockMovement;
use App\Retail\Inventory;
use App\Retail\Store;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ProductController extends Controller
{
    public static function filtered(Store $s, Request $r)
    {
        $q = $s->products();
        $term = $r->string('q')->trim()->toString();
        if ($term !== '') {
            $q->where(function ($b) use ($term) {
                foreach (['sku', 'name', 'color', 'size', 'category'] as $field) {
                    $b->orWhere($field, 'like', '%'.$term.'%');
                }
            });
        }
        foreach (['category', 'color', 'size'] as $filter) {
            if ($r->filled($filter)) {
                $q->where($filter, $r->string($filter)->toString());
            }
        }
        if ($r->query('filter') === 'inactive') {
            $q->where('active', false);
        } else {
            $q->where('active', true);
        }
        match ($r->query('filter')) {
            'held' => $q->where('reserved', '>', 0),
            'low' => $q->whereRaw('stock_on_hand - reserved BETWEEN 1 AND 5'),
            'empty' => $q->whereColumn('stock_on_hand', '<=', 'reserved'),
            default => null,
        };

        return $q;
    }

    public function index(Request $r, Store $s)
    {
        $stock = $r->routeIs('inventory');
        $q = self::filtered($s, $r);
        $term = $r->string('q')->trim()->toString();
        if ($r->expectsJson()) {
            $s->check('sell');

            if ($r->boolean('picker')) {
                return $q->where('active', true)->whereColumn('stock_on_hand', '>', 'reserved')
                    ->orderBy('name')->orderBy('color')->orderBy('sku')
                    ->paginate(8, ['id', 'name', 'sku', 'color', 'size', 'price', 'stock_on_hand', 'reserved']);
            }

            return $q->where('active', true)->orderByRaw('case when sku = ? then 0 else 1 end', [$term])->orderBy('name')->limit(25)->get(['id', 'name', 'sku', 'color', 'size', 'price', 'stock_on_hand', 'reserved']);
        }
        $totals = (clone $q)->selectRaw('sum(stock_on_hand) as physical,sum(reserved) as held')->first();
        $products = $q->latest('id')->paginate(25)->withQueryString();
        $options = [];
        foreach (['category', 'color', 'size'] as $field) {
            $options[$field] = $s->products()->whereNotNull($field)->where($field, '!=', '')->distinct()->orderBy($field)->pluck($field);
        }
        $categories = $options['category'];

        return view('minipos.products', compact('products', 'stock', 'categories', 'options', 'totals'));
    }

    public function card(Store $s, int $product)
    {
        $p = $s->products()->findOrFail($product);
        $movements = StockMovement::where('shop_id', $s->id)->where('product_id', $p->id)->leftJoin('users', 'users.id', '=', 'stock_movements.user_id')->select('stock_movements.*', 'users.name as actor')->latest('stock_movements.id')->paginate(30);
        $holds = $s->orders()->where('status', 'ready')->join('order_items as i', 'orders.id', '=', 'i.order_id')->where('i.product_id', $p->id)->get(['orders.id', 'code', 'i.quantity']);

        return view('minipos.card', compact('p', 'movements', 'holds'));
    }

    public function save(Request $r, Store $s, ?int $product = null)
    {
        $s->check('manage');
        $v = $r->validate([
            'name' => 'required|string|max:165', 'sku' => 'nullable|string|max:80', 'category' => 'nullable|string|max:100',
            'unit' => 'required|string|max:24', 'price' => 'required|integer|between:0,1000000000',
            'color' => 'nullable|string|max:40', 'size' => 'nullable|string|max:32', 'active' => 'sometimes|boolean',
            'cost' => 'nullable|integer|between:0,1000000000', 'stock_on_hand' => 'nullable|integer|between:0,1000000',
            'variants' => 'sometimes|array|min:1|max:60', 'variants.*' => 'array:sku,color,size,stock_on_hand',
            'variants.*.sku' => 'required|string|max:80|distinct:ignore_case', 'variants.*.color' => 'nullable|string|max:40',
            'variants.*.size' => 'nullable|string|max:32', 'variants.*.stock_on_hand' => 'required|integer|between:0,1000000',
        ]);
        $fields = collect($v)->only(['name', 'category', 'unit', 'price', 'color', 'size'])->all();
        try {
            DB::transaction(function () use ($s, $v, $product, $fields) {
                if ($product) {
                    $p = $s->products()->lockForUpdate()->findOrFail($product);
                    $p->update($fields + ['sku' => $v['sku'] ?? $p->sku, 'active' => $v['active'] ?? $p->active]);

                    return;
                }
                foreach ($v['variants'] ?? [$v] as $variant) {
                    $data = collect($variant)->only(['color', 'size'])->all() + $fields;
                    $p = $s->products()->create($data + ['shop_id' => $s->id, 'warehouse_id' => $s->branch->warehouse_id, 'sku' => $variant['sku'] ?? 'SP-'.Str::upper(Str::random(8)), 'cost' => $v['cost'] ?? 0]);
                    if (! empty($variant['stock_on_hand'])) {
                        Inventory::move($s, $p, 'initial', (int) $variant['stock_on_hand']);
                    }
                }
            });
        } catch (UniqueConstraintViolationException $e) {
            throw ValidationException::withMessages(['sku' => 'Có mã SKU trùng trong cửa hàng. Chưa lưu thay đổi.']);
        }

        return ($product ? back() : redirect()->route('products.index'))->with('ok', 'Đã lưu sản phẩm.');
    }

    public function restock(Request $r, Store $s, int $product)
    {
        $s->check('stock');
        $v = $r->validate(['quantity' => 'required|integer|between:1,1000000', 'type' => 'sometimes|in:restock,waste', 'note' => 'nullable|string|max:200|required_if:type,waste', 'cost' => 'nullable|integer|between:0,1000000000']);
        $type = $v['type'] ?? 'restock';
        if ($type === 'waste') {
            $s->check('manage');
        }
        DB::transaction(function () use ($s, $v, $product, $type) {
            $p = $s->products()->lockForUpdate()->findOrFail($product);
            Inventory::move($s, $p, $type, $type === 'waste' ? -$v['quantity'] : (int) $v['quantity'], 0, null, $v['note'] ?? null, isset($v['cost']) && $type === 'restock' ? (int) $v['cost'] : null);
        });

        return back()->with('ok', 'Đã cập nhật tồn kho.');
    }
}
