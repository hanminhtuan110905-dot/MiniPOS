<?php
namespace App\Http\Controllers\MiniPos;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Http\Request;
class DashboardController extends Controller {
 public function __invoke(Request $r){$shop=$r->session()->get('shop_id');return view('minipos.dashboard',[
 'products'=>Product::where('shop_id',$shop)->count(),
 'awaiting'=>Order::where('shop_id',$shop)->where('status','awaiting_confirmation')->count(),
 'ready'=>Order::where('shop_id',$shop)->where('status','ready')->count(),
 'dispatched'=>Order::where('shop_id',$shop)->where('status','dispatched')->count(),
 'recent'=>Order::where('shop_id',$shop)->latest()->limit(6)->get(),
 ]);}
}
