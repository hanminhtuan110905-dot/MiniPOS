<?php
namespace App\Http\Controllers\MiniPos;
use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
class ProductController extends Controller {
 public function index(Request $r){$id=$r->session()->get('shop_id');return view('minipos.products',['products'=>Product::where('shop_id',$id)->orderBy('name')->paginate(30)]);}
 public function store(Request $r){$v=$r->validate(['name'=>'required|string|max:180','sku'=>'required|string|max:80','category'=>'nullable|string|max:100','unit'=>'required|string|max:30','price'=>'required|integer|min:0','stock_on_hand'=>'required|integer|min:0']);$id=$r->session()->get('shop_id');if(Product::where('shop_id',$id)->where('sku',$v['sku'])->exists())return back()->withErrors(['sku'=>'SKU đã tồn tại trong shop']);DB::transaction(function()use($v,$id,$r){$p=Product::create($v+['shop_id'=>$id]);if($p->stock_on_hand)StockMovement::create(['shop_id'=>$id,'product_id'=>$p->id,'user_id'=>$r->user()->id,'type'=>'initial','quantity'=>$p->stock_on_hand]);});return back()->with('ok','Đã tạo sản phẩm');}
 public function restock(Request $r, Product $product){$id=$r->session()->get('shop_id');abort_unless($product->shop_id===$id,404);$v=$r->validate(['quantity'=>'required|integer|min:1|max:1000000']);DB::transaction(function()use($product,$v,$r,$id){$p=Product::whereKey($product->id)->lockForUpdate()->firstOrFail();$p->increment('stock_on_hand',$v['quantity']);StockMovement::create(['shop_id'=>$id,'product_id'=>$p->id,'user_id'=>$r->user()->id,'type'=>'restock','quantity'=>$v['quantity']]);});return back()->with('ok','Đã nhập kho');}
}
