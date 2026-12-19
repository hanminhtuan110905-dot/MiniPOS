<?php

namespace App\Http\Middleware;

use App\Retail\Store;
use Closure;
use Illuminate\Http\Request;

class EnsureShopSelected
{
    public function handle(Request $request, Closure $next)
    {
        $id = (int) $request->session()->get('shop_id');
        $shop = $request->user()->shops()->whereKey($id)->first();
        if (! $shop) {
            $request->session()->forget('shop_id');

            return redirect()->route('shops.index');
        }
        // Chặn biểu mẫu của tab cũ ghi nhầm sau khi đổi shop ở tab khác.
        if ($request->has('_shop') && $request->integer('_shop') !== $id) {
            abort(409, 'Cửa hàng đang làm việc đã thay đổi. Hãy tải lại trang.');
        }
        $request->session()->put('shop_id', $id);
        $store = new Store($shop, $request->user());
        app()->instance(Store::class, $store);
        view()->share('store', $store);

        return $next($request);
    }
}
