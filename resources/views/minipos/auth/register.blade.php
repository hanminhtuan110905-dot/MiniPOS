@extends('minipos.layout')
@section('title','Đăng ký')
@section('content')
<section class="auth">
    <x-brand/>
    <h1>Tạo tài khoản</h1>
    <div class="tabs">
        <a class="{{ request('join')?'':'on' }}" href="{{ route('register') }}">Chủ cửa hàng</a>
        <a class="{{ request('join')?'on':'' }}" href="{{ route('register',['join'=>1]) }}">Nhân viên</a>
    </div>
    <form class="stack" action="{{ route('register.submit') }}" method="post">
        @csrf
        @if(request('join'))
            <label>Mã mời từ chủ cửa hàng<input name="invite" required></label>
        @else
            <label>Tên cửa hàng<input name="shop_name" value="{{ old('shop_name') }}" required maxlength="120"></label>
        @endif
        <label>Họ tên<input name="name" value="{{ old('name') }}" autocomplete="name" maxlength="100" required></label>
        <label>Email<input name="email" type="email" autocomplete="email" value="{{ old('email') }}" required></label>
        <label>Mật khẩu<input name="password" type="password" minlength="10" maxlength="72" autocomplete="new-password" required placeholder="Từ 10 ký tự"></label>
        <label>Nhập lại mật khẩu<input name="password_confirmation" type="password" autocomplete="new-password" required></label>
        <button class="primary">Đăng ký</button>
        <a href="{{ route('login') }}">Đã có tài khoản? Đăng nhập</a>
    </form>
</section>
@endsection
