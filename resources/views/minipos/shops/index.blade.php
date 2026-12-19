@extends('minipos.layout')
@section('title','Chọn cửa hàng')
@section('content')
<section class="sheet shop-select">
    <div class="report-head">
        <h1>Chọn cửa hàng</h1>
        <span class="sheet-meta"><x-i name="UserRound"/> {{ auth()->user()->name }}</span>
    </div>
    <div class="table">
        <table>
            <thead><tr><th>Cửa hàng</th><th>Vai trò</th><th>Thao tác</th></tr></thead>
            <tbody>
            @forelse($shops as $shop)
                <tr>
                    <td><b>{{ $shop->name }}</b></td>
                    <td>{{ \App\Retail\Store::ROLES[$shop->pivot->role] ?? 'Liên hệ chủ shop' }}</td>
                    <td><form action="{{ route('shops.select') }}" method="post">
                        @csrf
                        <button class="primary" name="shop_id" value="{{ $shop->id }}">Truy cập <x-i name="ChevronRight"/></button>
                    </form></td>
                </tr>
            @empty
                <tr><td colspan="3">Chưa có cửa hàng. Nhập mã mời hoặc tạo cửa hàng mới.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="pad stack">
        <details><summary>Tham gia bằng mã mời</summary>
            <form class="flex" method="post" action="{{ route('shops.join') }}">@csrf<input name="invite" required placeholder="Nhập mã mời"><button class="primary">Tham gia</button></form>
        </details>
        <details><summary>Tạo cửa hàng mới</summary>
            <form class="flex" method="post" action="{{ route('shops.create') }}">@csrf<input name="name" required maxlength="120" placeholder="Tên cửa hàng"><button class="primary">Tạo mới</button></form>
        </details>
    </div>
</section>
@endsection
