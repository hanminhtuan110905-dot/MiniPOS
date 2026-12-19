<?php

namespace App\Retail;

use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\Shop;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class Store
{
    const ROLES = ['owner' => 'Chủ cửa hàng', 'manager' => 'Quản lý', 'cashier' => 'Thu ngân', 'warehouse' => 'Thủ kho'];

    public readonly int $id;

    public readonly string $role;

    public readonly object $branch;

    public function __construct(public Shop $shop, public User $user)
    {
        $this->id = $shop->id;
        $this->role = $shop->pivot->role;
        abort_unless(isset(self::ROLES[$this->role]), 403);
        $this->branch = DB::table('branches as b')->join('warehouses as w', 'b.id', '=', 'w.branch_id')
            ->where('b.shop_id', $this->id)->select('b.*', 'w.id as warehouse_id', 'w.name as warehouse')->orderBy('b.id')->firstOrFail();
    }

    public function can(string $permission): bool
    {
        return match ($permission) {
            'team' => $this->role === 'owner',
            'manage' => in_array($this->role, ['owner', 'manager']),
            'stock' => $this->role !== 'cashier',
            'sell' => $this->role !== 'warehouse',
            default => false,
        };
    }

    public function check(string $permission): void
    {
        abort_unless($this->can($permission), 403);
    }

    public function products()
    {
        return Product::where('shop_id', $this->id);
    }

    public function orders()
    {
        return Order::where('orders.shop_id', $this->id);
    }

    public function customers()
    {
        return Customer::where('shop_id', $this->id);
    }

    public function maxDiscount(): int
    {
        return ['owner' => 100, 'manager' => 30, 'cashier' => 5, 'warehouse' => 0][$this->role];
    }

    public static function create(User $user, string $name): Shop
    {
        return DB::transaction(function () use ($user, $name) {
            $shop = Shop::create(['name' => $name]);
            $shop->users()->attach($user->id, ['role' => 'owner']);

            return $shop;
        });
    }

    public static function join(User $user, string $token): int
    {
        return DB::transaction(function () use ($user, $token) {
            $invite = DB::table('shop_invites')->where('digest', hash('sha256', $token))
                ->where('expires_at', '>', now())->lockForUpdate()->first();
            if (! $invite || $user->shops()->whereKey($invite->shop_id)->exists()) {
                throw ValidationException::withMessages(['invite' => 'Mã mời hết hạn, đã dùng hoặc bạn đã tham gia cửa hàng.']);
            }
            $user->shops()->attach($invite->shop_id, ['role' => $invite->role]);
            DB::table('shop_invites')->where('id', $invite->id)->delete();

            return $invite->shop_id;
        });
    }

    public function invite(string $role): string
    {
        $token = Str::random(24);
        DB::table('shop_invites')->insert(['shop_id' => $this->id, 'role' => $role, 'digest' => hash('sha256', $token), 'expires_at' => now()->addDay()]);

        return $token;
    }
}
