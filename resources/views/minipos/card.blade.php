@extends('minipos.layout')
@section('title','Thẻ kho')
@section('content')
<section class="sheet ledger">
    <div class="report-head">
        <h1>Thẻ kho · {{ $p->sku }} · {{ $p->label }}</h1>
        <span class="sheet-meta"><x-i name="Warehouse"/> {{ $store->branch->warehouse }}</span>
    </div>
    <x-sheet-tools>
        <a class="btn" href="{{ route('inventory') }}">‹ Tồn kho</a>
        <span class="sheet-meta">Tồn thực tế <b>{{ $p->stock_on_hand }}</b> Đang giữ <b>{{ $p->reserved }}</b> Có thể bán <b>{{ $p->available }}</b></span>
    </x-sheet-tools>
    @if(count($holds))
        <div class="pad flex">Đơn đang giữ
        @foreach($holds as $h)<a href="{{ route('orders.show',$h->id) }}">{{ $h->code }} ({{ $h->quantity }})</a>@endforeach
        </div>
    @endif
    <div class="table"><table>
        <thead><tr><th>Thời gian</th><th>Nghiệp vụ</th><th>Người thực hiện</th><th class="num">Thay đổi tồn</th><th class="num">Thay đổi giữ</th><th class="num">Tồn sau</th><th class="num">Giữ sau</th><th>Ghi chú</th></tr></thead>
        <tbody>
        @forelse($movements as $m)
            <tr>
            <td>{{ $m->created_at->timezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i') }}</td>
            <td>{{ ['initial'=>'Đầu kỳ','reserve'=>'Giữ hàng','dispatch'=>'Xuất kho','restock'=>'Nhập kho','release'=>'Bỏ giữ','sale'=>'Bán tại quầy','waste'=>'Xuất hủy','return'=>'Trả hàng'][$m->type]??$m->type }}
            @if($m->order_id)<a href="{{ route('orders.show',$m->order_id) }}">#{{ $m->order_id }}</a>@endif</td>
            <td>{{ $m->actor }}</td><td class="num">{{ $m->quantity }}</td><td class="num">{{ $m->reserved_delta }}</td><td class="num">{{ $m->balance??'—' }}</td><td class="num">{{ $m->held??'—' }}</td><td>{{ $m->note }}</td></tr>
        @empty
            <tr><td colspan="8">Chưa phát sinh biến động.</td></tr>
        @endforelse
        </tbody>
    </table></div><x-pager :data="$movements" label="biến động"/>
@if($store->can('manage'))
<div class="pad hide-print"><details><summary>Xuất hủy hàng lỗi, hỏng hoặc thất thoát</summary>
    <form action="{{ route('products.restock',$p->id) }}" class="flex" method="post">
        <x-fields/><input name="type" type="hidden" value="waste">
        <input type="number" name="quantity" placeholder="Số lượng" min="1" max="{{ $p->available }}" required><input name="note" placeholder="Lý do xuất hủy" required>
        <button class="danger" data-ask="Xác nhận trừ kho?">Xuất hủy</button>
    </form>
</details></div>
@endif
</section>
@endsection
