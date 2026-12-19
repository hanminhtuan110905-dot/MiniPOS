@extends('minipos.layout')
@section('title','Đơn hàng')
@section('content')
<section class="sheet ledger">
<div class="report-head">
    <h1>Đơn hàng</h1>
    <form class="filters report-query hide-print" action="{{ route('orders.index') }}">
        @if($status)<input type="hidden" name="status" value="{{ $status }}">@endif
        @if(request('customer'))<input type="hidden" name="customer" value="{{ request()->integer('customer') }}">@endif
        <label class="lookup"><span>Tìm kiếm</span><input type="search" name="q" placeholder="Mã đơn, tên khách, SĐT" value="{{ request('q') }}"></label>
        <div class="date-pair"><span>Ngày lập</span>
            <input type="date" name="from" aria-label="Từ ngày" value="{{ request('from') }}"> –
            <input type="date" name="to" aria-label="Đến ngày" value="{{ request('to') }}">
        </div>
        <label><span>Kênh bán</span><select name="channel" aria-label="Kênh bán">
            <option value="">Tất cả</option>
            <option value="pos" @selected(request('channel')==='pos')>Tại quầy</option>
            <option value="online" @selected(request('channel')==='online')>Giao hàng</option>
        </select></label>
        <label><span>Thanh toán</span><select name="pay" aria-label="Thanh toán"><option value="">Tất cả</option>
            @foreach(\App\Models\Order::PAY as $k=>$label)
                <option value="{{ $k }}" @selected(request('pay')===$k)>{{ $label }}{{ $k==='paid_manual'?' (cũ)':'' }}</option>
            @endforeach
        </select></label>
        <button class="primary">Lọc</button><a href="{{ route('orders.index') }}">Xóa lọc</a>
    </form>
</div>
<x-sheet-tools>
    @if($store->can('sell'))
        <a class="btn primary" href="{{ route('pos',['cod'=>1]) }}"><x-i name="Plus"/> Tạo đơn COD</a>
        <a class="btn" href="{{ route('pos') }}"><x-i name="Monitor"/> Bán tại quầy</a>
    @endif
    @if($store->can('manage'))
        <a class="btn" href="{{ route('reports.staff',array_filter(request()->only('from','to','channel'))) }}"><x-i name="Table2"/> Báo cáo nhân viên</a>
    @endif
</x-sheet-tools>
<div class="tabs">
    <a class="{{ !$status?'on':'' }}" href="{{ route('orders.index',request()->only('customer','channel','pay','q','from','to')) }}">Tất cả <small>{{ $counts->sum() }}</small></a>
    @foreach(\App\Models\Order::STATES as $k=>$text)
        <a class="{{ $status===$k?'on':'' }}" href="{{ route('orders.index',request()->only('customer','channel','pay','q','from','to')+['status'=>$k]) }}">{{ $text }} <small>{{ $counts[$k]??0 }}</small></a>
    @endforeach
</div>
@include('minipos.order-table',['rows'=>$orders])
<x-pager :data="$orders" label="đơn"/>
</section>
@endsection
