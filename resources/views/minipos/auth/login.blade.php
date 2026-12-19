@extends('minipos.layout')
@section('title','Đăng nhập')
@section('content')
<section class="auth">
    <x-brand/>
    <h1>Đăng nhập</h1>
    <form action="{{ route('login.submit') }}" class="stack" method="post">
        @csrf
        <label>Email<input name="email" type="email" value="{{ old('email') }}" autocomplete="username" autofocus required></label>
        <label>Mật khẩu<input name="password" type="password" autocomplete="current-password" required></label>
        <button class="primary">Đăng nhập</button>
        <a href="{{ route('register') }}">Tạo tài khoản hoặc tham gia cửa hàng</a>
    </form>
</section>
@endsection
