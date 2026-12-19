<?php

namespace App\Http\Controllers\MiniPos;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Retail\Store;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function form()
    {
        return view('minipos.auth.login');
    }

    public function registerForm()
    {
        return view('minipos.auth.register');
    }

    public function register(Request $r)
    {
        $v = $r->validate([
            'name' => 'required|string|max:100', 'email' => 'required|email|max:255|unique:users,email',
            'password' => 'required|string|min:10|max:72|confirmed', 'shop_name' => 'nullable|required_without:invite|string|max:120',
            'invite' => 'nullable|string|max:80',
        ], ['email.unique' => 'Email đã được đăng ký. Hãy đăng nhập để tiếp tục.', 'password.confirmed' => 'Hai mật khẩu chưa khớp.']);
        try {
            [$user,$shopId] = DB::transaction(function () use ($v) {
                $user = User::create(['name' => $v['name'], 'email' => $v['email'], 'password' => $v['password']]);
                $id = ! empty($v['invite']) ? Store::join($user, $v['invite']) : Store::create($user, $v['shop_name'])->id;

                return [$user, $id];
            });
        } catch (UniqueConstraintViolationException $e) {
            if (! User::where('email', $v['email'])->exists()) {
                throw $e;
            }
            throw ValidationException::withMessages(['email' => 'Email đã được đăng ký. Vui lòng đăng nhập.']);
        }
        Auth::login($user);
        $r->session()->regenerate();
        $r->session()->put('shop_id', $shopId);

        return redirect()->route('dashboard');
    }

    public function login(Request $r)
    {
        $v = $r->validate(['email' => 'required|email', 'password' => 'required|string']);
        if (! Auth::attempt($v)) {
            return back()->withErrors(['email' => 'Email hoặc mật khẩu không đúng'])->onlyInput('email');
        }
        $r->session()->regenerate();
        $r->session()->forget('shop_id');
        $shops = $r->user()->shops()->limit(2)->get();
        if ($shops->count() === 1) {
            $r->session()->put('shop_id', $shops->first()->id);

            return redirect()->route('dashboard');
        }

        return redirect()->route('shops.index');
    }

    public function logout(Request $r)
    {
        Auth::logout();
        $r->session()->invalidate();
        $r->session()->regenerateToken();

        return redirect()->route('login');
    }
}
