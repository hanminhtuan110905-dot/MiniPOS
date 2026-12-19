<div class="table"><table>
<thead><tr><th>Mã đơn</th><th>Thời gian</th><th>Khách hàng</th><th>Trạng thái</th><th>Thanh toán</th><th class="num">Giá trị đơn (₫)</th></tr></thead>
<tbody>
@forelse($rows as $o)
    <tr>
        <td><a href="{{ route('orders.show',$o->id) }}">{{ $o->code }}</a><small>{{ $o->channel==='online'?'Giao hàng':($o->channel==='pos'?'Tại quầy':'Khác') }}</small></td>
        <td>{{ $o->created_at->timezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i') }}</td>
        <td>{{ $o->customer_name }}<small>{{ $o->customer_phone }}</small></td>
        <td><x-status :order="$o"/></td>
        <td>{{ $o::PAY[$o->payment_status] ?? $o->payment_status }}<small>{{ $o::METHODS[$o->payment_method] ?? $o->payment_method }}</small></td>
        <td class="num"><b>{{ number_format($o->net,0,',','.') }}</b>@if($o->debt)<small class="danger">Nợ {{ number_format($o->debt,0,',','.') }}</small>@endif</td>
    </tr>
@empty
    <tr><td colspan="6"><div class="empty"><x-i name="ShoppingBag"/>Chưa có đơn hàng phù hợp</div></td></tr>
@endforelse
</tbody></table></div>
