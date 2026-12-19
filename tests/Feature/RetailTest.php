<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\Shop;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class RetailTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Shop $shop;

    private Product $p;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        $this->shop = Shop::create(['name' => 'Mộc']);
        $this->shop->users()->attach($this->user, ['role' => 'owner']);
        $this->p = $this->item($this->shop, 'A');
        $this->actingAs($this->user)->withSession(['shop_id' => (string) $this->shop->id]);
    }

    private function item(Shop $shop, string $sku): Product
    {
        return Product::create(['shop_id' => $shop->id, 'name' => 'Áo', 'sku' => $sku, 'unit' => 'cái', 'price' => 350000, 'stock_on_hand' => 5]);
    }

    private function cart(array $overrides = []): array
    {
        return $overrides + ['request_key' => (string) Str::uuid(), 'lines' => [['product_id' => $this->p->id, 'quantity' => 2]], 'payment_method' => 'cash'];
    }

    private function role(string $role)
    {
        $this->shop->users()->updateExistingPivot($this->user->id, ['role' => $role]);
    }

    public function test_views_and_string_shop_id_after_login()
    {
        $this->post('/shops/select', ['shop_id' => (string) $this->shop->id])->assertRedirect('/dashboard');
        foreach (['/shops', '/dashboard', '/settings', '/pos', '/products', '/inventory', '/inventory/'.$this->p->id, '/orders', '/orders/a', '/customers'] as $url) {
            $this->get($url)->assertOk();
        }
        $this->post('/products/'.$this->p->id.'/restock', ['quantity' => 2])->assertRedirect();
        $this->assertEquals(7, $this->p->fresh()->stock_on_hand);
    }

    public function test_split_checkout_and_retry_are_recorded_once()
    {
        $data = $this->cart(['payments' => ['cash' => 300000, 'transfer' => 400000]]);
        $this->postJson('/orders', $data)->assertOk();
        $this->postJson('/orders', $data)->assertOk();
        $this->assertDatabaseCount('orders', 1);
        $order = Order::first();
        $this->get('/orders/'.$order->id)->assertOk()->assertSee('300.000')->assertSee('400.000');
        $this->assertDatabaseHas('payments', ['amount' => 300000, 'method' => 'cash']);
        $this->assertDatabaseHas('payments', ['amount' => 400000, 'method' => 'transfer']);
        $this->assertDatabaseCount('payments', 2);
        $this->assertDatabaseHas('stock_movements', ['quantity' => -2, 'balance' => 3]);
        $this->assertSame(3, $this->p->fresh()->stock_on_hand);
        $data['lines'][0]['quantity'] = 1;
        $this->postJson('/orders', $data)->assertUnprocessable();
        $this->get('/dashboard')->assertOk()->assertSee('700.000');
    }

    public function test_multiple_skus_and_change()
    {
        $other = $this->item($this->shop, 'B');
        $data = $this->cart(['payments' => ['cash' => 1100000]]);
        $data['lines'][] = ['product_id' => $other->id, 'quantity' => 1];
        $this->postJson('/orders', $data)->assertOk();
        $this->assertDatabaseHas('payments', ['amount' => 1050000]);
        $this->assertSame(4, $other->fresh()->stock_on_hand);
        $this->assertDatabaseCount('order_items', 2);
    }

    public function test_rejects_price_tampering_oversell_and_overpayment_by_bank()
    {
        $data = $this->cart();
        $data['lines'][0]['price'] = 1;
        $this->postJson('/orders', $data)->assertUnprocessable();
        $data = $this->cart();
        $data['lines'][0]['quantity'] = 6;
        $this->postJson('/orders', $data)->assertUnprocessable();
        $this->postJson('/orders', $this->cart(['payments' => ['transfer' => 700001]]))->assertUnprocessable();
        $this->assertSame(5, $this->p->fresh()->stock_on_hand);
        $this->assertDatabaseCount('payments', 0);
    }

    public function test_same_sku_across_shops_does_not_share_data()
    {
        $b = Shop::create(['name' => 'Shop B']);
        $p = $this->item($b, 'A');
        $this->get('/inventory/'.$p->id)->assertNotFound();
        $this->postJson('/orders', $this->cart(['lines' => [['product_id' => $p->id, 'quantity' => 1]]]))->assertNotFound();
        $this->postJson('/orders', $this->cart(['_shop' => $b->id]))->assertStatus(409);
        $this->assertDatabaseCount('orders', 0);
        $this->postJson('/orders', $this->cart())->assertOk();
        $this->assertSame(5, $p->fresh()->stock_on_hand);
        $this->shop->users()->detach($this->user);
        $this->get('/orders')->assertRedirect('/shops');
    }

    public function test_invite_is_single_use_and_owner_cannot_be_demoted()
    {
        $token = $this->post('/settings/invite', ['role' => 'cashier'])->assertRedirect()->getSession()->get('code');
        $this->post('/settings/access/'.$this->user->id, ['role' => 'remove'])->assertNotFound();
        $member = User::factory()->create();
        $this->actingAs($member)->post('/shops/join', ['invite' => $token])->assertRedirect('/dashboard');
        $this->get('/settings')->assertForbidden();
        $this->assertDatabaseHas('shop_user', ['user_id' => $member->id, 'role' => 'cashier']);
        $this->actingAs(User::factory()->create())->post('/shops/join', ['invite' => $token])->assertSessionHasErrors('invite');
    }

    public function test_cashier_and_warehouse_limits_are_enforced_on_server()
    {
        $this->role('cashier');
        $this->get('/products')->assertDontSee('Giá vốn');
        $this->post('/products/'.$this->p->id.'/restock', ['quantity' => 1])->assertForbidden();
        $this->postJson('/orders', $this->cart(['discount' => 35001, 'discount_reason' => 'Thử']))->assertUnprocessable();
        $this->postJson('/orders', $this->cart(['discount' => 35000, 'discount_reason' => 'Ưu đãi']))->assertOk();
        $this->post('/orders/'.Order::first()->id.'/void', ['reason' => 'Sai'])->assertForbidden();
        $this->role('warehouse');
        $this->postJson('/orders', $this->cart())->assertForbidden();
        $this->get('/customers')->assertForbidden();
        $this->get('/pos')->assertForbidden();
        $this->post('/products/'.$this->p->id.'/restock', ['quantity' => 1])->assertRedirect();
    }

    public function test_reservation_prevents_conflicting_sale_and_can_be_released()
    {
        $this->postJson('/orders', $this->cart(['payment_method' => 'cod', 'customer_name' => 'An', 'customer_phone' => '0900000000']))->assertOk();
        $id = Order::first()->id;
        $this->assertSame(0, $this->p->fresh()->reserved);
        $this->post("/orders/$id/confirm")->assertRedirect();
        $this->get('/inventory/'.$this->p->id)->assertOk()->assertSee(Order::first()->code);
        $this->postJson('/orders', $this->cart(['lines' => [['product_id' => $this->p->id, 'quantity' => 4]]]))->assertUnprocessable();
        $this->postJson('/orders', $this->cart(['lines' => [['product_id' => $this->p->id, 'quantity' => 3]]]))->assertOk();
        $this->assertSame(0, $this->p->fresh()->available);
        $this->post("/orders/$id/cancel")->assertRedirect();
        $this->assertSame(2, $this->p->fresh()->available);
        $this->assertSame(0, $this->p->fresh()->reserved);
    }

    public function test_cod_is_not_cash_until_collected()
    {
        $this->postJson('/orders', $this->cart(['payment_method' => 'cod', 'customer_name' => 'An', 'customer_phone' => '0900000000']))->assertOk();
        $id = Order::first()->id;
        $this->post("/orders/$id/confirm")->assertRedirect();
        $this->post("/orders/$id/dispatch")->assertRedirect();
        $this->assertDatabaseCount('payments', 0);
        $this->post("/orders/$id/collect")->assertRedirect();
        $this->postJson("/orders/$id/collect")->assertUnprocessable();
        $this->assertDatabaseCount('payments', 1);
        $this->assertSame(3, $this->p->fresh()->available);
    }

    public function test_return_refunds_after_discount_only_once()
    {
        $this->postJson('/orders', $this->cart(['discount' => 50000, 'discount_reason' => 'Ưu đãi']))->assertOk();
        $o = Order::first();
        $id = $o->items()->first()->id;
        $route = '/orders/'.$o->id.'/return';
        $d = ['returns' => [$id => 1], 'reason' => 'Sai size'];
        $this->post($route, $d)->assertRedirect();
        $this->assertSame(4, $this->p->fresh()->available);
        $this->assertDatabaseHas('payments', ['amount' => -325000]);
        $this->post($route, $d)->assertRedirect();
        $this->postJson($route, $d)->assertUnprocessable();
        $this->assertSame(5, $this->p->fresh()->available);
        $this->assertEquals(0, DB::table('payments')->sum('amount'));
    }

    public function test_named_customer_credit_and_partial_collection()
    {
        $d = $this->cart(['payments' => ['cash' => 500000], 'on_credit' => true]);
        $this->postJson('/orders', $d)->assertUnprocessable();
        $this->postJson('/orders', $d + ['customer_name' => 'Hà', 'customer_phone' => '0912345678'])->assertOk();
        $o = Order::first();
        $this->get('/customers?debt=1')->assertOk()->assertSee('200.000');
        $this->post('/orders/'.$o->id.'/settle', ['amount' => 100000])->assertRedirect();
        $this->assertSame(100000, $o->fresh()->debt);
        $this->postJson('/orders/'.$o->id.'/settle', ['amount' => 100001])->assertUnprocessable();
        $this->assertDatabaseCount('customers', 1);
    }

    public function test_stock_average_cost_and_duplicate_variant_rollback()
    {
        $this->post('/products', ['name' => 'Polo', 'unit' => 'cái', 'price' => 150000, 'stock_on_hand' => 10, 'cost' => 100000, 'sku' => 'PL'])->assertRedirect();
        $p = Product::where('sku', 'PL')->firstOrFail();
        $this->post('/products/'.$p->id.'/restock', ['quantity' => 20, 'cost' => 130000])->assertRedirect();
        $this->assertSame(120000, $p->fresh()->cost);
        $this->post('/products', ['name' => 'Polo', 'unit' => 'cái', 'price' => 150000, 'variants' => [
            ['sku' => 'NEW', 'stock_on_hand' => 10], ['sku' => 'PL', 'stock_on_hand' => 2],
        ]])->assertSessionHasErrors('sku');
        $this->assertDatabaseMissing('products', ['sku' => 'NEW']);
    }

    public function test_partial_return_replay_cannot_refund_another_unit()
    {
        $this->postJson('/orders', $this->cart())->assertOk();
        $o = Order::first();
        $d = ['returns' => [$o->items()->first()->id => 1], 'reason' => 'Đổi ý', 'action_key' => Str::uuid()->toString()];
        for ($j = 0; $j < 2; $j++) {
            $this->post('/orders/'.$o->id.'/return', $d)->assertRedirect();
        }
        $this->assertSame(4, $this->p->fresh()->stock_on_hand);
        $this->assertSame(350000, $o->fresh()->refunded);
    }

    public function test_csv_preview_does_not_update_existing_products()
    {
        $csv = "sku,name,color,size,category,unit,price,cost,stock_on_hand\nA,Trùng,Đỏ,S,Áo,cái,100,50,2\nB,Polo,Đỏ,S,Áo,cái,350000,170000,3\n";
        $file = UploadedFile::fake()->createWithContent('sample.csv', $csv);
        $preview = $this->post('/catalog/preview', ['catalog' => $file])->assertOk()->assertSee('Mã đã tồn tại');
        $this->assertDatabaseCount('products', 1);
        $this->post('/catalog/commit', ['token' => $preview->viewData('token')])->assertRedirect();
        $this->assertDatabaseCount('products', 2);
        $this->assertSame(5, $this->p->fresh()->stock_on_hand);
        $this->assertDatabaseHas('products', ['sku' => 'B', 'stock_on_hand' => 3]);
        $this->assertStringContainsString('Polo', $this->get('/catalog/csv')->streamedContent());
        $this->role('cashier');
        $this->get('/catalog/csv')->assertForbidden();
    }

    public function test_other_shop_cannot_read_order_or_customer_or_change_state()
    {
        $this->postJson('/orders', $this->cart(['customer_name' => 'Thảo', 'customer_phone' => '0900000000', 'payment_method' => 'cod']))->assertOk();
        $o = Order::first();
        $b = Shop::create(['name' => 'B']);
        $b->users()->attach($this->user, ['role' => 'owner']);
        $this->post('/shops/select', ['shop_id' => $b->id]);
        $this->get('/orders/'.$o->id)->assertNotFound();
        $this->post('/orders/'.$o->id.'/confirm')->assertNotFound();
        $this->getJson('/customers?q=0900000000')->assertExactJson([]);
        $this->get('/dashboard')->assertDontSee($o->code);
        $this->assertSame(0, $this->p->fresh()->reserved);
    }

    public function test_picker_only_lists_available_variants_in_current_shop_without_cost()
    {
        $this->item(Shop::create(['name' => 'Other']), 'OTHER');
        $this->item($this->shop, 'HELD')->update(['reserved' => 5]);
        $this->item($this->shop, 'OFF')->update(['active' => false]);
        $this->role('cashier');
        $this->getJson('/products?picker=1')->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.sku', 'A')->assertJsonMissingPath('data.0.cost');
    }

    public function test_inventory_combines_filters_and_recalculates_totals()
    {
        $this->p->update(['color' => 'Be', 'size' => 'M', 'reserved' => 2]);
        $this->item($this->shop, 'B')->update(['color' => 'Be', 'size' => 'L']);
        $this->item($this->shop, 'C')->update(['color' => 'Red', 'size' => 'M']);
        $this->get('/inventory?size=M&color=Be')->assertOk()
            ->assertViewHas('products', fn ($rows) => $rows->total() === 1 && $rows->first()->sku === 'A')
            ->assertViewHas('totals', fn ($row) => (int) $row->physical === 5 && (int) $row->held === 2);
    }

    public function test_dashboard_distinguishes_order_channel_and_day_of_collection()
    {
        $this->travelTo(now('Asia/Ho_Chi_Minh')->startOfDay()->utc()->subMinute());
        $this->postJson('/orders', $this->cart())->assertOk();
        $this->travel(2)->minutes();
        $this->postJson('/orders', $this->cart(['payment_method' => 'cod', 'customer_name' => 'An', 'customer_phone' => '0900000000']))->assertOk();
        $this->get('/dashboard?days=1')->assertOk()->assertViewHas('channels',
            fn ($data) => $data['pos']['orders'] === 0 && $data['online']['orders'] === 1 && $data['online']['received'] === 0);
        $this->get('/dashboard?days=7')->assertOk()->assertViewHas('channels',
            fn ($data) => (int) $data['pos']['net'] === 700000 && $data['online']['net'] === 0);
        $this->get('/orders?channel=online')->assertViewHas('counts', fn ($counts) => $counts->sum() === 1 && $counts->has('awaiting_confirmation'));
        $this->travelBack();
    }

    public function test_staff_report_groups_split_payments_and_partial_returns_once()
    {
        $other = $this->item($this->shop, 'B');
        $this->postJson('/orders', $this->cart([
            'lines' => [['product_id' => $other->id, 'quantity' => 1], ['product_id' => $this->p->id, 'quantity' => 1]],
            'payments' => ['cash' => 300000, 'transfer' => 350000], 'discount' => 50000, 'discount_reason' => 'Thành viên',
        ]))->assertOk();
        $order = Order::first();
        $this->postJson('/orders/'.$order->id.'/return', ['returns' => [$order->items()->first()->id => 1], 'reason' => 'Sai size'])->assertRedirect();
        $this->get('/reports/staff')->assertOk()->assertViewHas('total', fn ($t) => $t['sold'] === 1 && $t['units'] === 2 && $t['gross'] === 700000 && $t['refunds'] === 325000
            && $t['revenue'] === 325000 && $t['cash'] === -25000 && $t['transfer'] === 350000 && $t['net'] === 325000);
        $this->get('/reports/staff?by=cashier')->assertOk()->assertViewHas('total', fn ($t) => $t['sold'] === 1 && $t['received'] === 650000 && $t['net'] === 325000);
        $this->get('/reports/staff?channel=online')->assertViewHas('total', fn ($t) => $t['net'] === 0);
        $this->get('/reports/staff?from=2026-04-12&to=2026-04-10')->assertSessionHasErrors('to');
    }

    public function test_staff_report_separates_collection_date_and_employee_from_order_creation()
    {
        $this->postJson('/orders', $this->cart())->assertOk();
        $collector = User::factory()->create(['name' => '=test']);
        $this->shop->users()->attach($collector, ['role' => 'cashier']);
        DB::table('payments')->update(['user_id' => $collector->id, 'created_at' => '2025-05-31 17:00:00']);
        $url = '/reports/staff?by=cashier&from=2025-06-01&to=2025-06-01&staff='.$collector->id;
        $this->get($url)->assertOk()->assertViewHas('total', fn ($t) => $t['net'] === 700000);
        $this->assertStringContainsString("'=test", $this->get($url.'&export=csv')->streamedContent());
        $this->get('/reports/staff?staff='.$collector->id)->assertViewHas('total', fn ($t) => $t['net'] === 0);
        $other = Shop::create(['name' => 'Khác']);
        $other->users()->attach($this->user, ['role' => 'manager']);
        $this->post('/shops/select', ['shop_id' => $other->id]);
        $this->get('/reports/staff')->assertViewHas('total', fn ($t) => $t['net'] === 0);
        $this->get($url)->assertSessionHasErrors('staff');
        $this->actingAs($collector)->withSession(['shop_id' => $this->shop->id])->get('/reports/staff?export=csv')->assertForbidden();
    }

    public function test_order_filters_use_local_calendar_dates_and_preserve_the_period()
    {
        $this->postJson('/orders', $this->cart())->assertOk();
        $order = Order::first();
        $url = '/orders?from=2026-03-01&to=2026-03-01';
        foreach (['2026-02-28 17:00:00', '2026-03-01 16:59:59'] as $time) {
            $order->update(['created_at' => $time]);
            $this->get($url)->assertOk()->assertSee($order->code)->assertSee('from=2026-03-01');
        }
        $order->update(['created_at' => '2026-03-01 17:00:00']);
        $this->get($url)->assertOk()->assertDontSee($order->code);
        $this->get('/orders?to=2026-03-02')->assertOk()->assertSee($order->code);
        $this->get('/orders?from=2026-03-02&to=2026-03-01')->assertSessionHasErrors('to');
    }
}
