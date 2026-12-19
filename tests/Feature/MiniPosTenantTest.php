<?php
namespace Tests\Feature;
use App\Models\Order;
use App\Models\Product;
use App\Models\Shop;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
class MiniPosTenantTest extends TestCase {
 use RefreshDatabase;
 public function test_shop_member_cannot_access_another_shops_products():void{
  $user=User::factory()->create();$a=Shop::create(['name'=>'A']);$b=Shop::create(['name'=>'B']);$a->users()->attach($user->id,['role'=>'owner']);$p=Product::create(['shop_id'=>$b->id,'name'=>'Secret','sku'=>'SECRET','unit'=>'cái','price'=>100,'stock_on_hand'=>5]);
  $this->actingAs($user)->withSession(['shop_id'=>$a->id])->post('/products/'.$p->id.'/restock',['quantity'=>1])->assertNotFound();$this->assertDatabaseHas('products',['id'=>$p->id,'stock_on_hand'=>5]);
 }
 public function test_cod_confirmation_reserves_then_dispatch_deducts_once():void{
  $user=User::factory()->create();$shop=Shop::create(['name'=>'A']);$shop->users()->attach($user->id,['role'=>'owner']);$p=Product::create(['shop_id'=>$shop->id,'name'=>'Pen','sku'=>'PEN','unit'=>'cái','price'=>10000,'stock_on_hand'=>5]);
  $client=$this->actingAs($user)->withSession(['shop_id'=>$shop->id]);$client->post('/orders',['customer_name'=>'Tester','payment_method'=>'cod','product_id'=>$p->id,'quantity'=>2])->assertRedirect();$o=Order::firstOrFail();$this->assertSame('awaiting_confirmation',$o->status);$client->post('/orders/'.$o->id.'/confirm')->assertRedirect();$this->assertEquals(2,$p->fresh()->reserved);$client->post('/orders/'.$o->id.'/dispatch')->assertRedirect();$this->assertEquals(3,$p->fresh()->stock_on_hand);$this->assertEquals(0,$p->fresh()->reserved);$client->post('/orders/'.$o->id.'/dispatch')->assertSessionHasErrors();$this->assertEquals(3,$p->fresh()->stock_on_hand);
 }
}
