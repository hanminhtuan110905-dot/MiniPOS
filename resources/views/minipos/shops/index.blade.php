@extends('minipos.layout')
@section('title','Chọn cửa hàng')
@section('content')
<section class="auth shops">
    <div class="row"><x-brand/><form method="post" action="{{ route('logout') }}">@csrf<button>Đăng xuất</button></form></div>
    <h1>Chọn cửa hàng</h1>
    <div class="stack">
        @foreach($shops as $shop)
        <form action="{{ route('shops.select') }}" method="post">
            @csrf
            <button class="shopline" name="shop_id" value="{{ $shop->id }}"><x-i name="Store"/><span>{{ $shop->name }}<small>{{ \App\Retail\Store::ROLES[$shop->pivot->role] ?? 'Liên hệ chủ shop' }}</small></span><x-i name="ChevronRight"/></button>
        </form>
        @endforeach
        <details><summary>Tham gia bằng mã mời</summary>
            <form class="flex" method="post" action="{{ route('shops.join') }}">@csrf<input name="invite" required placeholder="Nhập mã mời"><button class="primary">Tham gia</button></form>
        </details>
        <details><summary>Tạo cửa hàng mới</summary>
            <form class="flex" method="post" action="{{ route('shops.create') }}">@csrf<input name="name" required maxlength="120" placeholder="Tên cửa hàng"><button class="primary">Tạo mới</button></form>
        </details>
    </div>
</section>
@endsection
