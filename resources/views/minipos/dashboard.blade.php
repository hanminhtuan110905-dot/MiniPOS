@extends('minipos.layout')
@section('title','Tổng quan')
@section('content')
@php
    $number = static fn ($value) => number_format($value ?? 0,0,',','.');
    $period = $first->format('d/m').' – '.$today->format('d/m/Y');
    $queue = [
        ['Chờ xác nhận','ListChecks','status','awaiting_confirmation',$pending['awaiting_confirmation']??0],
        ['Chờ xuất kho','Package','status','ready',$pending['ready']??0],
        ['Đã xuất kho','Truck','status','dispatched',$pending['dispatched']??0],
        ['Đơn còn nợ','Wallet','pay','debt',$owing],
    ];
@endphp
<div class="title">
    <div class="flex"><h1>Tổng quan</h1><span class="muted context">{{ $store->branch->warehouse }}</span></div>
    <form class="flex">
        <a class="btn" href="{{ route('reports.staff',['from'=>$first->toDateString(), 'to'=>$today->toDateString()]) }}"><x-i name="Table2"/> Theo nhân viên</a>
        <span class="period"><x-i name="CalendarDays"/> {{ $period }}</span>
        <select aria-label="Khoảng thời gian" name="days" data-submit>
            @foreach([1,7,14,30] as $d)<option @selected($span===$d) value="{{ $d }}">{{ $d===1?'Hôm nay':$d.' ngày qua' }}</option>@endforeach
        </select>
        <button title="Làm mới" aria-label="Làm mới"><x-i name="RotateCcw"/></button>
    </form>
</div>

@if(!$stockTotals->n && $recent->isEmpty())
    <section class="start-shop">
        <h2>Thiết lập cửa hàng</h2>
        <div class="start-grid">
            <div><x-i name="Boxes"/><b>Nhập danh mục</b><p>Đã có danh sách hàng? Nhập mã, màu, size và tồn đầu từ file CSV.</p>
                <div class="flex"><a class="btn primary" href="{{ route('products.index',['import'=>1]) }}">Nhập CSV</a><a href="{{ route('catalog.csv',['sample'=>1]) }}">Tải mẫu</a></div></div>
            <div><x-i name="Package"/><b>Thêm từng sản phẩm</b><p>Nhập giá, số lượng và các phiên bản màu, size của cùng một mẫu.</p>
                <a class="btn" href="{{ route('products.index',['new'=>1]) }}"><x-i name="Plus"/> Thêm sản phẩm</a></div>
            <div><x-i name="UserRound"/><b>Khách hàng</b><p>Lưu thông tin liên hệ để tìm khách theo số điện thoại khi bán hàng.</p>
                <a class="btn" href="{{ route('customers',['new'=>1]) }}"><x-i name="Plus"/> Thêm khách hàng</a></div>
        </div>
    </section>
@endif

<div class="desk">
    <section class="summary-report">
        <h2>Thu tiền theo kênh bán <small>Đơn vị VND</small></h2>
        <div class="table"><table class="compact">
            <thead><tr><th>Kênh bán</th><th class="num" title="Đơn lập trong kỳ, trừ đơn đã hủy">Đơn mới</th><th class="num">Tiền thu</th><th class="num">Hoàn tiền</th><th class="num">Thực thu</th></tr></thead>
            <tbody>
            @foreach($channels + ['total' => $total] as $key => $row)
                <tr @class(['total-line'=>$key==='total'])>
                    <td>@if($key==='total')Tổng cộng @else<span class="marker {{ $key }}"></span>{{ $names[$key] }}@endif</td>
                    @foreach($row as $field => $amount)<td @class(['num','em'=>$field==='net'])>{{ $number($amount) }}</td>@endforeach
                </tr>
            @endforeach
            </tbody>
        </table></div>
        <details class="mobile-amounts">
            <summary>Tiền thu và hoàn tiền</summary>
            @foreach($channels + ['total'=>$total] as $key=>$row)
                <div><b>{{ $names[$key] ?? 'Tổng cộng' }}</b><span>Thu {{ $number($row['received']) }}</span><span>Hoàn {{ $number($row['refund']) }}</span></div>
            @endforeach
        </details>
    </section>
    <section class="todo">
        <h2>Đơn cần xử lý <a href="{{ route('orders.index') }}">Tất cả đơn</a></h2>
        @foreach($queue as [$label,$icon,$filter,$status,$count])
            <a class="workline" href="{{ route('orders.index',[$filter=>$status]) }}"><x-i :name="$icon"/>{{ $label }}<b>{{ $count }}</b><x-i name="ChevronRight"/></a>
        @endforeach
    </section>
    @if($showChart)
    <section class="chart">
        <h2>Tiền thu theo ngày <small>Trước hoàn tiền</small></h2>
        <div class="plot">
            @for($i=0;$i<=4;$i++)
                <div class="grid" style="bottom:{{ $i*25 }}%"><span>{{ $number($peak*$i/4) }}</span></div>
            @endfor
            @foreach($days as $day=>$money)
                <div class="column" tabindex="0">
                    <span>{{ $day }} · {{ $number(array_sum($money)) }} ₫
                        @foreach($channels as $key=>$row)<br>{{ $names[$key] }} · {{ $number($money[$key]) }}@endforeach
                    </span>
                    @foreach($money as $key=>$amount)<div class="{{ $key }}" style="height:{{ 100*$amount/$peak }}%"></div>@endforeach
                    @if($loop->index%ceil($span/7)===0)<small>{{ $day }}</small>@endif
                </div>
            @endforeach
        </div>
        <div class="legend flex">@foreach($channels as $key=>$row)<span><i class="marker {{ $key }}"></i>{{ $names[$key] }}</span>@endforeach</div>
    </section>
    @else
    <section class="shortcuts">
        <h2>Thao tác nhanh</h2>
        <div class="quick-grid">
            @foreach([['pos',[],'Monitor','Bán tại quầy'],['pos',['cod'=>1],'Truck','Lên đơn COD'],['inventory',[],'Warehouse','Tra tồn kho'],['orders.index',[],'ReceiptText','Tìm hóa đơn'],['products.index',['new'=>1],'Plus','Thêm sản phẩm'],['customers',[],'UserRound','Tìm khách hàng']] as [$route,$params,$icon,$label])
                <a href="{{ route($route,$params) }}"><x-i :name="$icon"/>{{ $label }}<x-i name="ChevronRight"/></a>
            @endforeach
        </div>
        @if($methods)
            <div class="totals flex">Thực thu @foreach($methods as $method=>$value)<span>{{ \App\Models\Order::METHODS[$method]??$method }} <b>{{ $number($value) }} ₫</b></span>@endforeach</div>
        @endif
    </section>
    @endif
    <section class="inventory-glance" data-switcher>
        <div class="tabs">
            <button class="on" data-local-tab="low" aria-pressed="true">Sắp hết hàng</button>
            <button data-local-tab="sold" aria-pressed="false" title="Theo số lượng bán sau trả của các đơn hoàn thành lập trong kỳ">Bán chạy</button>
            <a href="{{ route('inventory') }}">Xem kho</a>
        </div>
        <div id="low">
            @forelse($low as $p)
                <a class="rank" href="{{ route('card',$p->id) }}"><span>{{ $p->sku }}</span><b>{{ $p->label }}</b><strong class="{{ $p->available?'amber':'danger' }}">{{ $p->available?'Còn '.$p->available:'Đã hết' }}</strong></a>
            @empty
                <p class="pad">{{ $stockTotals->n?'Không có mã đang bán nào còn từ 5 đơn vị trở xuống.':'Chưa có mã hàng đang bán.' }}</p>
            @endforelse
        </div>
        <div id="sold" hidden>
            @forelse($popular as $p)
                <a class="rank" href="{{ route('card',$p->id) }}"><span>{{ $p->sku }}</span><b>{{ implode(' · ',array_filter([$p->name,$p->color,$p->size])) }}</b><strong>{{ $p->sold }}</strong></a>
            @empty
                <p class="pad">Chưa có sản phẩm bán ra trong kỳ.</p>
            @endforelse
        </div>
        <div class="totals flex">Tồn {{ $number($stockTotals->physical) }} <a href="{{ route('inventory',['filter'=>'held']) }}">Giữ {{ $number($stockTotals->held) }}</a> <b>Có thể bán {{ $number($stockTotals->physical-$stockTotals->held) }}</b></div>
    </section>
</div>
@if($recent->isNotEmpty())
<section class="latest">
    <h2>Đơn hàng mới nhất <a href="{{ route('orders.index') }}">Xem tất cả</a></h2>
    @include('minipos.order-table',['rows'=>$recent,'compact'=>true])
</section>
@endif
@endsection
