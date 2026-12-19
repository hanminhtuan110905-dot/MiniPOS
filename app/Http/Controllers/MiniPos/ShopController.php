<?php
namespace App\Http\Controllers\MiniPos;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
class ShopController extends Controller {
 public function index(Request $r){return view('minipos.shops.index',['shops'=>$r->user()->shops()->get()]);}
 public function select(Request $r){$v=$r->validate(['shop_id'=>'required|integer']);abort_unless($r->user()->shops()->where('shops.id',$v['shop_id'])->exists(),403);$r->session()->put('shop_id',$v['shop_id']);return redirect()->route('dashboard');}
}
