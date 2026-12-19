@extends('minipos.layout')
@section('title','Tổng quan')
@section('content')
<div class="title">
    <h1>Tổng quan</h1>
    <div class="flex">
        <a class="btn" href="{{ route('shops.index') }}"><x-i name="Store"/> {{ $store->branch->name }}</a>
        <form><select aria-label="Khoảng thời gian" name="days" data-submit>
            @foreach([7,14,30] as $d)<option @selected($span===$d) value="{{ $d }}">{{ $d }} ngày qua</option>@endforeach
        </select></form>
    </div>
</div>
@if(!$n)
<section class="getting row pad">
    <div><strong>Bắt đầu với sản phẩm đầu tiên</strong><p>Nhập mã hàng, giá và tồn đầu kỳ để mở bán tại quầy.</p></div>
    <a class="btn primary" href="{{ route('products.index',['new'=>1]) }}"><x-i name="Plus"/> Thêm sản phẩm</a>
</section>
@endif
<section class="metrics">
    @foreach([['Wallet','Thực thu sau hoàn',$received-$refund,' ₫',''],['ShoppingBag','Đơn mới, chưa hủy',$count,'',''],['ListChecks','Chờ xác nhận',$pending['awaiting_confirmation']??0,'','awaiting_confirmation'],['Truck','Chờ xuất kho',$pending['ready']??0,'','ready']] as $k=>$m)
    <a href="{{ route('orders.index',['status'=>$m[4]]) }}"><span class="tile t{{ $k }}"><x-i :name="$m[0]"/></span><div>{{ $m[1] }}<strong>{{ number_format($m[2],0,',','.') }}{{ $m[3] }}</strong><small>{{ $k<2?$span.' ngày qua':'Hiện tại' }}</small></div></a>
    @endforeach
</section>
<div class="split">
<section>
    <h2>Tiền thu theo ngày <small>@if($refund)Hoàn {{ number_format($refund,0,',','.') }} ₫@else Đơn vị VNĐ @endif</small></h2>
    @if($received)
    <div class="plot">
        @for($i=0;$i<=4;$i++)
        <div class="grid" style="bottom:{{ $i*25 }}%"><span>{{ number_format($peak*$i/4,0,',','.') }}</span></div>
        @endfor
        @foreach($days as $day=>$money)
        <div class="column" tabindex="0">
            <span>{{ $day }} · {{ number_format(array_sum($money),0,',','.') }} ₫</span>
            <div style="height:{{ 100*$money['pos']/$peak }}%"></div>
            <div style="height:{{ 100*$money['online']/$peak }}%"></div>
            @if($loop->index%ceil($span/7)===0)<small>{{ $day }}</small>@endif
        </div>
        @endforeach
    </div>
    <div class="legend flex"><span> Tại quầy</span><span> Đơn online</span></div>
    @else
    <div class="empty tall"><x-i name="ChartNoAxesCombined"/>Chưa có khoản thu trong kỳ<a href="{{ route('pos') }}">Mở quầy bán hàng</a></div>
    @endif
</section>
<section>
    <h2>Cần nhập hàng <a href="{{ route('inventory') }}">Xem kho</a></h2>
    @forelse($low as $p)
        <a class="listrow" href="{{ route('card',$p->id) }}"><div>{{ $p->label }}<small>{{ $p->sku }}</small></div><strong class="{{ $p->available?'amber':'danger' }}">{{ $p->available?'Còn '.$p->available:'Hết hàng' }}</strong></a>
    @empty
        <div class="empty tall"><x-i name="Package"/>{{ $n?'Không có mã hàng nào còn từ 5 đơn vị trở xuống.':'Chưa có sản phẩm' }}</div>
    @endforelse
</section>
</div>
<section>
    <h2>Đơn hàng gần đây <a href="{{ route('orders.index') }}">Tất cả đơn hàng</a></h2>
    @include('minipos.order-table',['rows'=>$recent])
</section>
@endsection
