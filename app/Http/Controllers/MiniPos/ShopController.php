<?php

namespace App\Http\Controllers\MiniPos;

use App\Http\Controllers\Controller;
use App\Retail\Store;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ShopController extends Controller
{
    public function index(Request $r)
    {
        return view('minipos.shops.index', ['shops' => $r->user()->shops()->get()]);
    }

    public function select(Request $r)
    {
        $v = $r->validate(['shop_id' => 'required|integer']);
        abort_unless($r->user()->shops()->whereKey($v['shop_id'])->exists(), 403);
        $r->session()->put('shop_id', (int) $v['shop_id']);

        return redirect()->route('dashboard');
    }

    public function join(Request $r)
    {
        $v = $r->validate(['invite' => 'required|string|max:80']);
        $r->session()->put('shop_id', Store::join($r->user(), $v['invite']));

        return redirect()->route('dashboard');
    }

    public function create(Request $r)
    {
        $name = $r->validate(['name' => 'required|string|max:120'])['name'];
        $r->session()->put('shop_id', Store::create($r->user(), $name)->id);

        return redirect()->route('dashboard');
    }

    public function team(Store $store)
    {
        $store->check('team');

        return view('minipos.team', ['members' => $store->shop->users()->get(), 'invites' => DB::table('shop_invites')->where('shop_id', $store->id)->where('expires_at', '>', now())->get()]);
    }

    public function settings(Request $r, Store $store)
    {
        $store->check('team');
        $v = $r->validate(['name' => 'required|string|max:120', 'branch' => 'required|string|max:120', 'phone' => 'nullable|string|max:25', 'address' => 'nullable|string|max:255']);
        DB::transaction(function () use ($store, $v) {
            $store->shop->update(['name' => $v['name']]);
            DB::table('branches')->where('id', $store->branch->id)->update(['name' => $v['branch'], 'phone' => $v['phone'] ?? null, 'address' => $v['address'] ?? null]);
        });

        return back()->with('ok', 'Đã lưu thông tin cửa hàng.');
    }

    public function invite(Request $r, Store $store)
    {
        $store->check('team');
        $role = $r->validate(['role' => 'required|in:manager,cashier,warehouse'])['role'];

        return back()->with('code', $store->invite($role));
    }

    public function revoke(Store $store, int $invite)
    {
        $store->check('team');
        DB::table('shop_invites')->where('shop_id', $store->id)->where('id', $invite)->delete();

        return back()->with('ok', 'Đã thu hồi mã mời.');
    }

    public function access(Request $r, Store $store, int $member)
    {
        $store->check('team');
        $role = $r->validate(['role' => 'required|in:manager,cashier,warehouse,remove'])['role'];
        $row = DB::table('shop_user')->where('shop_id', $store->id)->where('user_id', $member)->where('role', '!=', 'owner');
        abort_unless($row->exists(), 404);
        $role === 'remove' ? $row->delete() : $row->update(['role' => $role, 'updated_at' => now()]);

        return back()->with('ok', 'Đã cập nhật quyền.');
    }
}
