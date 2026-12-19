@extends('minipos.layout')
@section('title','Bán hàng tại quầy')
@push('head')
<script defer src="{{ asset('retail/pos.js') }}?v=grid3"></script>
@endpush
@section('content')
<div class="sheet counter-sheet" id="pos" data-shop="{{ $store->id }}" data-user="{{ $store->user->id }}" data-max="{{ $store->maxDiscount() }}" data-products="{{ route('products.index') }}" data-customers="{{ route('customers') }}" data-orders="{{ route('orders.store') }}">
    <section class="basket">
        <div class="poshead">
            <h1>Bán hàng</h1>
            <div class="picker">
                <label class="search"><x-i name="Barcode"/><input id="find" placeholder="Quét mã hoặc tìm sản phẩm (F2)" type="search" autocomplete="off" autofocus></label>
                <div id="suggestions" class="suggest" hidden></div>
            </div>
            <small id="stock-note"><x-i name="Warehouse"/> {{ $store->branch->warehouse }}</small>
        </div>
        <div class="ticketbar">
            <div id="bills" class="billtabs"></div>
            <button id="new" class="primary" title="Treo đơn, mở hóa đơn mới (F10)" aria-label="Hóa đơn mới"><x-i name="Plus"/></button>
            <button id="hold"><x-i name="History"/> Treo đơn</button>
        </div>
        <div id="cart" class="table"></div>
        <div class="cartmemo">
            <input id="note" placeholder="Ghi chú đơn hàng" maxlength="255" aria-label="Ghi chú đơn hàng">
            <small>Giỏ tạm chưa giữ hàng</small>
        </div>
        <div id="quick-pick">
            <div class="pickerhead">
                <button class="plain" id="expand" aria-expanded="true" aria-controls="goods"><x-i name="Boxes"/> Chọn nhanh <x-i name="ChevronDown"/></button>
                <select id="group" aria-label="Nhóm hàng">
                    <option value="">Tất cả nhóm hàng</option>
                    @foreach($groups as $group)<option>{{ $group }}</option>@endforeach
                </select>
                <div class="pagecontrols">
                    <button class="plain" id="backward" aria-label="Trang trước">‹</button>
                    <span id="position"></span>
                    <button class="plain" id="forward" aria-label="Trang sau">›</button>
                </div>
            </div>
            <div id="goods"></div>
            @if($store->can('manage'))<a id="add-stock" href="{{ route('products.index',['new'=>1]) }}" hidden>Thêm sản phẩm</a>@endif
        </div>
    </section>
    <section class="checkout">
        <div class="tabs">
            <button id="counter"><x-i name="Monitor"/> Tại quầy</button><button id="cod"><x-i name="Truck"/> Giao COD</button>
        </div>
        <div class="pad stack">
            <div class="row operator"><span>Thu ngân</span><b>{{ $store->user->name }}</b></div>
            <div class="picker">
                <label class="search"><x-i name="UserRound"/><input id="who" placeholder="Tìm khách theo tên, SĐT (F4)" type="search" autocomplete="off"></label>
                <div id="people" class="suggest" hidden></div>
            </div>
            <div class="pair">
                <input id="buyer" placeholder="Tên khách lẻ" maxlength="120" aria-label="Tên khách">
                <input id="phone" type="tel" placeholder="Điện thoại" maxlength="15" aria-label="Điện thoại">
            </div>
            <input id="address" placeholder="Địa chỉ nhận hàng" maxlength="255" aria-label="Địa chỉ nhận hàng">
            <hr>
            <div class="row"><span>Tiền hàng <b id="qty" class="count"></b></span><b id="subtotal"></b></div>
            <label class="row">Giảm giá
                <span class="flex"><input class="money" id="discount" aria-label="Giảm giá" type="text" inputmode="numeric" autocomplete="off" placeholder="0"><select id="unit" aria-label="Kiểu giảm"><option>₫</option><option>%</option></select></span>
            </label>
            <input id="why" placeholder="Lý do giảm giá" maxlength="150" aria-label="Lý do giảm giá">
            <div class="row big">Khách cần trả <strong id="total"></strong></div>
            <div id="pay" class="stack">
                <b>Phương thức thanh toán</b>
                <div id="methods" class="methods">
                    <button data-method="cash"><x-i name="Banknote"/>Tiền mặt</button><button data-method="transfer"><x-i name="ArrowUpRight"/>Chuyển khoản</button>
                    <button data-method="card">Thẻ</button><button data-method="wallet">Ví điện tử</button>
                    <button data-method="split">Kết hợp</button>
                </div>
                <label id="bankrow" class="row">Chuyển khoản<input class="money" type="text" inputmode="numeric" autocomplete="off" id="bank" placeholder="0"></label>
                <label id="cashrow" class="row">Khách đưa<input class="money" type="text" inputmode="numeric" autocomplete="off" id="given"></label>
                <div class="flex" id="quick">
                    <button data-money="0">Vừa đủ</button><button data-round="50000"></button><button data-round="100000"></button><button data-round="500000"></button>
                </div>
                <div class="row" id="diffrow"><span id="diff-label"></span><b id="diff"></b></div>
                <label class="flex" id="creditrow"><input type="checkbox" id="credit">Ghi nợ phần còn thiếu cho khách</label>
                <label class="flex" id="verifiedrow"><input type="checkbox" id="verified">Đã kiểm tra giao dịch và nhận đủ tiền</label>
            </div>
            <p id="codnote">Chỉ giữ hàng sau khi xác nhận đơn. Tiền COD được ghi nhận khi shop đối soát.</p>
            <div class="notice error" id="warning" role="alert" hidden></div>
            <button id="finish" class="primary">Thanh toán</button>
        </div>
    </section>
</div>
@endsection
