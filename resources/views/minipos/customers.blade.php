@extends('minipos.layout')
@section('title','Khách hàng')
@section('content')
<section class="sheet ledger">
    <div class="report-head">
        <h1>Khách hàng</h1>
        <form class="filters report-query hide-print">
            <label class="lookup"><span>Tìm kiếm</span><input type="search" name="q" value="{{ request('q') }}" placeholder="Tên hoặc số điện thoại"></label>
            <label><span>Công nợ</span>
                <select name="debt"><option value="">Tất cả</option><option value="1" @selected(request('debt'))>Còn nợ</option></select>
            </label>
            <button class="primary">Lọc</button><a href="{{ route('customers') }}">Xóa lọc</a>
        </form>
    </div>
    <x-sheet-tools>
        <button class="primary" data-dialog="customer" @if(request("new")) data-auto @endif><x-i name="Plus"/> Thêm khách hàng</button>
        <a class="btn" href="{{ route('orders.index',['pay'=>'debt']) }}"><x-i name="Wallet"/> Đơn còn nợ</a>
    </x-sheet-tools>
    <div class="table"><table>
        <thead><tr><th>Khách hàng</th><th>Điện thoại</th><th>Địa chỉ</th><th>Ghi chú</th><th class="num">Đơn hàng</th><th class="num">Còn nợ (₫)</th><th>Thao tác</th></tr>
        <tr class="sheet-total"><th>Tổng trang</th><td>{{ $customers->count() }} khách</td><td></td><td></td>
            <td class="num">{{ $customers->getCollection()->sum('orders_count') }}</td>
            <td class="num">{{ number_format($customers->getCollection()->sum('orders_sum_debt'),0,',','.') }}</td><td></td>
        </tr></thead>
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
