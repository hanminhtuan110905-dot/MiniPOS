@extends('minipos.layout')
@section('title','Khách hàng')
@section('content')
<div class="title"><h1>Khách hàng</h1><button class="good" data-dialog="customer" @if(request("new")) data-auto @endif><x-i name="Plus"/> Thêm khách hàng</button></div>
<section>
    <form class="filters">
        <label class="search"><x-i name="Search"/><input type="search" name="q" value="{{ request('q') }}" placeholder="Tên hoặc số điện thoại"></label>
        <label class="flex"><input name="debt" type="checkbox" value="1" @checked(request('debt'))> Còn nợ</label>
        <button class="primary">Lọc</button><a href="{{ route('customers') }}">Xóa lọc</a>
    </form>
    <div class="table"><table>
        <thead><tr><th>Khách hàng</th><th>Điện thoại</th><th>Địa chỉ</th><th>Ghi chú</th><th class="num">Đơn hàng</th><th class="num">Còn nợ (₫)</th><th></th></tr></thead>
        <tbody>
        @forelse($customers as $c)
            <tr><td><a href="{{ route('orders.index',['customer'=>$c->id]) }}">{{ $c->name }}</a></td><td>{{ $c->phone }}</td><td>{{ $c->address }}</td><td>{{ $c->note }}</td>
            <td class="num">{{ $c->orders_count }}</td><td class="num">{{ number_format($c->orders_sum_debt??0,0,',','.') }}</td>
            <td><button data-dialog="customer" data-url="{{ route('customers.save',$c->id) }}" data-fill="{{ json_encode($c->only(['name','phone','address','note'])) }}">Sửa</button></td></tr>
        @empty
            <tr><td colspan="7"><div class="empty"><x-i name="UserRound"/>Chưa có khách hàng phù hợp</div></td></tr>
        @endforelse
        </tbody>
    </table></div>
    <x-pager :data="$customers" label="khách"/>
</section>
<dialog id="customer">
    <h2>Hồ sơ khách hàng<button data-close><x-i name="X"/></button></h2>
    <form method="post" action="{{ route('customers.save') }}" class="stack pad"><x-fields/>
        <label>Họ và tên<input name="name" required maxlength="120"></label>
        <label>Điện thoại<input name="phone" type="tel" pattern="[0-9]{8,15}" required></label>
        <label>Địa chỉ<input name="address" maxlength="255"></label>
        <label>Ghi chú<input name="note" maxlength="255"></label><button class="primary">Lưu khách hàng</button>
    </form>
</dialog>
@endsection
