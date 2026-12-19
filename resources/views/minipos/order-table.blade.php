<div class="table"><table class="orderlist">
<thead><tr><th>Mã đơn</th><th>Thời gian</th><th>Khách hàng</th><th>Kênh bán</th><th>Trạng thái</th><th>Thanh toán</th>@unless(isset($compact))<th class="num">SL đặt</th><th class="num">Giảm giá (₫)</th><th class="num">Đã hoàn (₫)</th>@endunless<th class="num">Giá trị đơn (₫)</th></tr>
@unless(isset($compact))
    @php($activeOrders = $rows->getCollection()->where('status','!=','cancelled'))
    <tr class="sheet-total">
        <th>Tổng trang</th><td>{{ count($activeOrders) }} đơn chưa hủy</td><td></td><td></td><td></td><td></td>
        <td class="num">{{ $activeOrders->sum(fn($o)=>$o->items->sum('quantity')) }}</td>
        @foreach(['discount','refunded','net'] as $field)<td class="num">{{ number_format($activeOrders->sum($field),0,',','.') }}</td>@endforeach
    </tr>
@endunless
</thead>
<tbody>
@forelse($rows as $o)
    <tr>
        <td><a href="{{ route('orders.show',$o->id) }}">{{ $o->code }}</a></td>
        <td>{{ $o->created_at->timezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i') }}</td>
        <td>{{ $o->customer_name }}@if(!isset($compact))<small>{{ $o->customer_phone }}</small>@endif</td>
        <td>{{ $o->channel==='online'?'Giao hàng':($o->channel==='pos'?'Tại quầy':'Khác') }}</td>
        <td><x-status :order="$o"/></td>
        <td>{{ $o::PAY[$o->payment_status] ?? $o->payment_status }}@if(!isset($compact))<small>{{ $o::METHODS[$o->payment_method] ?? $o->payment_method }}</small>@endif</td>
        @unless(isset($compact))
            <td class="num">{{ $o->items->sum('quantity') }}</td>
            <td class="num">{{ number_format($o->discount,0,',','.') }}</td>
            <td class="num">{{ number_format($o->refunded,0,',','.') }}</td>
        @endunless
        <td class="num"><b>{{ number_format($o->net,0,',','.') }}</b>@if($o->debt)<small class="danger">Nợ {{ number_format($o->debt,0,',','.') }}</small>@endif</td>
    </tr>
@empty
    <tr><td colspan="{{ isset($compact)?7:10 }}"><div class="empty"><x-i name="ShoppingBag"/>Chưa có đơn hàng phù hợp</div></td></tr>
@endforelse
</tbody></table></div>
