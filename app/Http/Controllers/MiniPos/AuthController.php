<?php
namespace App\Http\Controllers\MiniPos;
use App\Http\Controllers\Controller;
use App\Models\Shop;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
class AuthController extends Controller {
 public function form(){return view('minipos.auth.login');}
 public function registerForm(){return view('minipos.auth.register');}
 public function register(Request $r){
  $v=$r->validate(['name'=>'required|string|max:100','email'=>'required|email|max:255|unique:users,email','password'=>'required|string|min:10|confirmed','shop_name'=>'required|string|max:120']);
  [$user,$shop]=DB::transaction(function()use($v){$u=User::create(['name'=>$v['name'],'email'=>$v['email'],'password'=>Hash::make($v['password'])]);$s=Shop::create(['name'=>$v['shop_name']]);$s->users()->attach($u->id,['role'=>'owner']);return [$u,$s];});
  Auth::login($user);$r->session()->regenerate();$r->session()->put('shop_id',$shop->id);return redirect()->route('dashboard');
 }
 public function login(Request $r){$v=$r->validate(['email'=>'required|email','password'=>'required']);if(!Auth::attempt($v)){return back()->withErrors(['email'=>'Email hoặc mật khẩu không đúng'])->onlyInput('email');}$r->session()->regenerate();$r->session()->forget('shop_id');return redirect()->route('shops.index');}
 public function logout(Request $r){Auth::logout();$r->session()->invalidate();$r->session()->regenerateToken();return redirect()->route('login');}
}
