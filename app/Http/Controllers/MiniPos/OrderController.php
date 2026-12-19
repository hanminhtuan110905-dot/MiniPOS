<?php
namespace App\Http\Controllers\MiniPos;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
class OrderController extends Controller {
 private function scoped(Request $r,Order $o): Order {abort_unless($o->shop_id===$r->session()->get('shop_id'),404);return $o;}
 public function index(Request $r,string $queue){$id=$r->session()->get('shop_id');$status=$queue==='a'?'ready':'awaiting_confirmation';return view('minipos.orders',['queue'=>$queue,'orders'=>Order::where('shop_id',$id)->where('status',$status)->with('items.product')->latest()->paginate(20),'products'=>Product::where('shop_id',$id)->orderBy('name')->get()]);}
 public function store(Request $r){
  $v=$r->validate(['customer_name'=>'required|string|max:120','customer_phone'=>'nullable|string|max:30','payment_method'=>'required|in:cod,cash','product_id'=>'required|integer','quantity'=>'required|integer|min:1|max:10000']);$shop=$r->session()->get('shop_id');
  DB::transaction(function()use($v,$shop){$p=Product::where('shop_id',$shop)->whereKey($v['product_id'])->lockForUpdate()->firstOrFail();if($p->available<$v['quantity'])throw ValidationException::withMessages(['quantity'=>'Không đủ tồn khả dụng']);
   // COD awaits phone confirmation: no reservation until confirmed. Manual cash orders are marked ready, not paid by gateway.
   $ready=$v['payment_method']==='cash';$o=Order::create(['shop_id'=>$shop,'code'=>'MP-'.strtoupper(Str::random(12)),'customer_name'=>$v['customer_name'],'customer_phone'=>$v['customer_phone']??null,'payment_method'=>$v['payment_method'],'payment_status'=>$ready?'paid_manual':'unpaid','status'=>$ready?'ready':'awaiting_confirmation','total'=>$p->price*$v['quantity']]);
   $o->items()->create(['product_id'=>$p->id,'quantity'=>$v['quantity'],'unit_price'=>$p->price]);if($ready)$p->increment('reserved',$v['quantity']);
  });return back()->with('ok','Đã tạo đơn');
 }
 public function confirm(Request $r,Order $order){$this->scoped($r,$order);DB::transaction(function()use($order){$o=Order::whereKey($order->id)->lockForUpdate()->firstOrFail();if($o->status!=='awaiting_confirmation')throw ValidationException::withMessages(['order'=>'Đơn đã được xử lý']);foreach($o->items()->orderBy('product_id')->get() as $item){$p=Product::whereKey($item->product_id)->lockForUpdate()->firstOrFail();if($p->available<$item->quantity)throw ValidationException::withMessages(['order'=>'Không đủ tồn để xác nhận đơn']);$p->increment('reserved',$item->quantity);}$o->update(['status'=>'ready']);});return back()->with('ok','Đã xác nhận, chuyển sang trang A');}
 public function cancel(Request $r,Order $order){$this->scoped($r,$order);DB::transaction(function()use($order){$o=Order::whereKey($order->id)->lockForUpdate()->firstOrFail();if(!in_array($o->status,['ready','awaiting_confirmation'],true))throw ValidationException::withMessages(['order'=>'Không thể hủy đơn này']);if($o->status==='ready')foreach($o->items()->orderBy('product_id')->get() as $item){$p=Product::whereKey($item->product_id)->lockForUpdate()->firstOrFail();if($p->reserved<$item->quantity)throw ValidationException::withMessages(['order'=>'Tồn giữ chỗ không hợp lệ']);$p->decrement('reserved',$item->quantity);}$o->update(['status'=>'cancelled']);});return back()->with('ok','Đã hủy đơn, vẫn lưu lịch sử');}
 public function dispatch(Request $r,Order $order){$this->scoped($r,$order);DB::transaction(function()use($order,$r){$o=Order::whereKey($order->id)->lockForUpdate()->firstOrFail();if($o->status!=='ready')throw ValidationException::withMessages(['order'=>'Đơn chưa sẵn sàng xuất kho']);foreach($o->items()->orderBy('product_id')->get() as $item){$p=Product::whereKey($item->product_id)->lockForUpdate()->firstOrFail();if($p->reserved<$item->quantity||$p->stock_on_hand<$item->quantity)throw ValidationException::withMessages(['order'=>'Số tồn không hợp lệ']);$p->decrement('reserved',$item->quantity);$p->decrement('stock_on_hand',$item->quantity);StockMovement::create(['shop_id'=>$o->shop_id,'product_id'=>$p->id,'order_id'=>$o->id,'user_id'=>$r->user()->id,'type'=>'dispatch','quantity'=>-$item->quantity]);}$o->update(['status'=>'dispatched']);});return back()->with('ok','Đã xuất kho');}
}
