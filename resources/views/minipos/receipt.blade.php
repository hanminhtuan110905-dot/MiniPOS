@extends('minipos.layout')
@section('title',$o->code)
@section('content')
<section class="sheet invoice">
<div class="report-head hide-print">
    <h1>Chi tiết đơn hàng · {{ $o->code }}</h1>
    <span class="sheet-meta"><x-i name="CalendarDays"/> {{ $o->created_at->timezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i') }}</span>
</div>
<x-sheet-tools :columns="false" :print="false">
    <a class="btn" href="{{ route('orders.index') }}">‹ Danh sách đơn</a>
    <button type="button" data-print><x-i name="Printer"/> In hóa đơn</button>
    @if($store->can('sell'))<a class="btn primary" href="{{ route('pos') }}">Bán tiếp</a>@endif
</x-sheet-tools>
<div class="split">
<section class="receipt">
    <div class="print-only"><strong>{{ $store->shop->name }}</strong><br>{{ $store->branch->address }}<br>{{ $store->branch->phone }}</div>
    <h2>{{ $o->code }} <x-status :order="$o"/></h2>
    <div class="row pad">
        <div><strong>{{ $o->customer_name }}</strong> {{ $o->customer_phone }}<small>{{ $o->address }}</small></div>
        <small class="print-only">{{ $o->created_at->timezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i') }}</small>
    </div>
    <div class="table"><table><thead><tr><th>Sản phẩm</th><th class="num">SL</th><th class="num">Đơn giá</th><th class="num">Tổng</th></tr></thead>
    <tbody>
    @foreach($o->items as $line)
        <tr><td>{{ $line->label??$line->product->label }}<small>{{ $line->product->sku }}</small></td><td class="num">{{ $line->quantity }}@if($line->returned)<small>Trả {{ $line->returned }}</small>@endif</td>
        <td class="num">{{ number_format($line->unit_price,0,',','.') }}</td><td class="num">{{ number_format($line->quantity*$line->unit_price,0,',','.') }}</td></tr>
    @endforeach
    </tbody></table></div>
    <div class="pad stack">
        @if($o->discount)<div class="row">Giảm giá · {{ $o->discount_reason }} <b>−{{ number_format($o->discount,0,',','.') }} ₫</b></div>@endif
        @if($o->refunded)<div class="row">Giá trị đã hoàn <b>−{{ number_format($o->refunded,0,',','.') }} ₫</b></div>@endif
        <div class="row big">Giá trị đơn <b>{{ number_format($o->net,0,',','.') }} ₫</b></div>
        <div class="row">{{ $o::METHODS[$o->payment_method] }} <strong>{{ $o::PAY[$o->payment_status] }}</strong></div>
        @foreach($payments as $pay)
            <div class="row">{{ $o::METHODS[$pay->method] }} <b>{{ number_format($pay->amount,0,',','.') }} ₫</b></div>
        @endforeach
        @if($o->debt)<div class="row danger">Còn nợ <b>{{ number_format($o->debt,0,',','.') }} ₫</b></div>@endif
        @if($o->note)<p>{{ $o->note }}</p>@endif
    </div>
</section>
<section class="hide-print">
    <h2>Xử lý đơn</h2>
    <div class="pad stack">
    @if($o->status==='awaiting_confirmation' && $store->can('sell'))
        <form method="post" action="{{ route('orders.confirm',$o->id) }}"><x-fields/><input type="hidden" name="action_key" value="{{ \Illuminate\Support\Str::uuid() }}"><button class="primary">Xác nhận và giữ hàng</button></form>
    @elseif($o->status==='ready' && $store->can('stock'))
        <form method="post" action="{{ route('orders.dispatch',$o->id) }}"><x-fields/><input type="hidden" name="action_key" value="{{ \Illuminate\Support\Str::uuid() }}"><button class="primary" data-ask="Xác nhận đã bàn giao và trừ tồn kho?">Xuất kho</button></form>
    @elseif(($o->status==='dispatched' || $o->debt>0) && $store->can('sell') && in_array($o->payment_status,['debt','unpaid']))
        <form method="post" class="stack" action="{{ route($o->debt?'orders.settle':'orders.collect',$o->id) }}">
            <x-fields/><input type="hidden" name="action_key" value="{{ \Illuminate\Support\Str::uuid() }}">
            @if($o->debt)<label>Số tiền thu nợ<input type="number" min="1" max="{{ $o->debt }}" value="{{ $o->debt }}" name="amount" required></label>@endif
            <select name="method" aria-label="Cách nhận tiền"><option value="transfer">Chuyển khoản</option><option value="cash">Tiền mặt</option></select>
            <button class="primary" data-ask="Chỉ xác nhận khi đã thực nhận tiền. Tiếp tục?">{{ $o->debt?'Thu nợ':'Xác nhận đã thu COD' }}</button>
        </form>
    @endif
    @if(in_array($o->status,['ready','awaiting_confirmation']) && $store->can('sell') && ($o->payment_status==='unpaid'||$store->can('manage')))
        <form method="post" class="flex" action="{{ route('orders.cancel',$o->id) }}"><x-fields/><input type="hidden" name="action_key" value="{{ \Illuminate\Support\Str::uuid() }}"><input name="reason" placeholder="Lý do hủy" required><button class="danger" data-ask="Hủy đơn này và giải phóng hàng đã giữ?">Hủy đơn</button></form>
    @endif
    @if($o->status==='completed' && $store->can('manage'))
        <details><summary>Trả hàng theo hóa đơn</summary>
            <form class="stack" method="post" action="{{ route('orders.return',$o->id) }}"><x-fields/><input type="hidden" name="action_key" value="{{ \Illuminate\Support\Str::uuid() }}">
                @foreach($o->items as $line)
                    <label class="row">{{ $line->label??$line->product->label }}<input class="qty" type="number" name="returns[{{ $line->id }}]" min="0" max="{{ $line->quantity-$line->returned }}" value="0"></label>
                @endforeach
                <small>Hoàn theo giá sau giảm, trừ công nợ trước. Hàng trả sẽ nhập lại kho bán.</small>
                <select name="method" aria-label="Hoàn qua"><option value="cash">Hoàn tiền mặt</option><option value="transfer">Hoàn chuyển khoản</option></select>
                <input name="reason" required placeholder="Lý do trả">
                <button data-ask="Xác nhận đã nhận hàng và xử lý hoàn tiền?">Ghi nhận trả hàng</button>
            </form>
        </details>
        @if(!$o->refunded && $o->created_at->copy()->timezone('Asia/Ho_Chi_Minh')->isToday())
        <details><summary>Hủy hóa đơn trong ngày</summary>
            <form method="post" class="stack" action="{{ route('orders.void',$o->id) }}"><x-fields/><input type="hidden" name="action_key" value="{{ \Illuminate\Support\Str::uuid() }}">
                <input name="reason" required placeholder="Lý do hủy"><select name="method" aria-label="Cách hoàn tiền"><option value="cash">Hoàn tiền mặt</option><option value="transfer">Hoàn chuyển khoản</option></select>
                <button class="danger" data-ask="Hủy toàn bộ hóa đơn, ghi nhận hoàn tiền và nhập lại kho?">Hủy hóa đơn</button>
            </form>
        </details>
        @endif
    @endif
    <strong>Lịch sử thao tác</strong>
    @forelse($events as $e)
        <div>{{ $e->action }}<small>{{ $e->name }} · {{ \Illuminate\Support\Carbon::parse($e->created_at)->timezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i') }}</small>{{ $e->reason }}</div>
    @empty
        <p>Đơn cũ chưa lưu nhật ký.</p>
    @endforelse
    </div>
</section>
</div>
</section>
@endsection
