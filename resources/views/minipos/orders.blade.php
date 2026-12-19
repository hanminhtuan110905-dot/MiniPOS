@extends('minipos.layout')
@section('title','Đơn hàng')
@section('content')
<div class="title"><h1>Đơn hàng</h1>
@if($store->can('sell'))<a class="btn good" href="{{ route('pos',['cod'=>1]) }}"><x-i name="Plus"/> Tạo đơn COD</a>@endif
</div>
<section>
<div class="tabs">
    <a class="{{ !$status?'on':'' }}" href="{{ route('orders.index',request()->only('customer','channel','pay','q')) }}">Tất cả <small>{{ $counts->sum() }}</small></a>
    @foreach(\App\Models\Order::STATES as $k=>$text)
        <a class="{{ $status===$k?'on':'' }}" href="{{ route('orders.index',request()->only('customer','channel','pay','q')+['status'=>$k]) }}">{{ $text }} <small>{{ $counts[$k]??0 }}</small></a>
    @endforeach
</div>
<form class="filters" action="{{ route('orders.index') }}">
    @if($status)<input type="hidden" name="status" value="{{ $status }}">@endif
    @if(request('customer'))<input type="hidden" name="customer" value="{{ request()->integer('customer') }}">@endif
    <label class="search"><x-i name="Search"/><input type="search" name="q" placeholder="Mã đơn, tên khách, điện thoại" value="{{ request('q') }}"></label>
    <select name="channel" aria-label="Kênh bán"><option value="">Tất cả kênh bán</option>
        <option value="pos" @selected(request('channel')==='pos')>Tại quầy</option>
        <option value="online" @selected(request('channel')==='online')>Giao hàng</option>
    </select>
    <select name="pay" aria-label="Thanh toán"><option value="">Tất cả thanh toán</option>
    @foreach(\App\Models\Order::PAY as $k=>$label)
        <option value="{{ $k }}" @selected(request('pay')===$k)>{{ $label }}{{ $k==='paid_manual'?' (cũ)':'' }}</option>
    @endforeach
    </select>
    <button class="primary"><x-i name="Filter"/> Lọc</button><a href="{{ route('orders.index') }}">Xóa lọc</a>
</form>
@include('minipos.order-table',['rows'=>$orders])
<x-pager :data="$orders" label="đơn"/>
</section>
@endsection
