<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;
use App\Models\Shop;
class EnsureShopSelected {
 public function handle(Request $request, Closure $next) {
  $id = $request->session()->get('shop_id');
  if (!$id || !Shop::whereKey($id)->whereHas('users',fn($q)=>$q->where('users.id',$request->user()->id))->exists()) {
   $request->session()->forget('shop_id');
   return redirect()->route('shops.index');
  }
  return $next($request);
 }
}
