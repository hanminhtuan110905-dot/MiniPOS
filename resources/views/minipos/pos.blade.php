@extends('minipos.layout')
@section('title','Bán hàng tại quầy')
@push('head')
<script defer src="{{ asset('retail/pos.js') }}"></script>
@endpush
@section('content')
<div id="pos" data-shop="{{ $store->id }}" data-user="{{ $store->user->id }}" data-max="{{ $store->maxDiscount() }}" data-products="{{ route('products.index') }}" data-customers="{{ route('customers') }}" data-orders="{{ route('orders.store') }}">
    <section class="basket">
        <div class="poshead">
            <div class="picker">
                <label class="search"><x-i name="Barcode"/><input id="find" placeholder="Quét mã hoặc tìm sản phẩm (F2)" type="search" autocomplete="off" autofocus></label>
                <div id="suggestions" class="suggest" hidden></div>
            </div>
            <div id="bills" class="billtabs"></div>
            <button id="new" title="Treo đơn, mở hóa đơn mới (F10)" aria-label="Hóa đơn mới"><x-i name="Plus"/></button>
        </div>
        <div id="cart" class="table"></div>
        <div class="row pad">
            <small id="stock-note">Giỏ đang mở chưa giữ tồn kho.</small>
            <button id="hold"><x-i name="History"/> Treo đơn</button>
        </div>
    </section>
    <section class="checkout">
        <div class="tabs">
            <button id="counter"><x-i name="Monitor"/> Tại quầy</button><button id="cod"><x-i name="Truck"/> Giao COD</button>
        </div>
        <div class="pad stack">
            <div class="picker">
                <label class="search"><x-i name="UserRound"/><input id="who" placeholder="Tìm khách theo tên, SĐT (F4)" type="search" autocomplete="off"></label>
                <div id="people" class="suggest" hidden></div>
            </div>
            <div class="pair">
                <input id="buyer" placeholder="Tên khách lẻ" maxlength="120" aria-label="Tên khách">
                <input id="phone" type="tel" placeholder="Điện thoại" maxlength="15" aria-label="Điện thoại">
            </div>
            <input id="address" placeholder="Địa chỉ nhận hàng" maxlength="255" aria-label="Địa chỉ nhận hàng">
            <input id="note" placeholder="Ghi chú đơn hàng" maxlength="255" aria-label="Ghi chú">
            <hr>
            <div class="row"><span>Tiền hàng <b id="qty" class="count"></b></span><b id="subtotal"></b></div>
            <label class="row">Giảm giá
                <span class="flex"><input class="money" id="discount" type="number" min="0" placeholder="0"><select id="unit" aria-label="Kiểu giảm"><option>₫</option><option>%</option></select></span>
            </label>
            <input id="why" placeholder="Lý do giảm giá" maxlength="150" aria-label="Lý do giảm giá">
            <div class="row big">Khách cần trả <strong id="total"></strong></div>
            <div id="pay" class="stack">
                <div id="methods" class="methods">
                    <button data-method="cash">Tiền mặt</button><button data-method="transfer">Chuyển khoản</button>
                    <button data-method="card">Thẻ</button><button data-method="wallet">Ví điện tử</button>
                    <button data-method="split">Kết hợp</button>
                </div>
                <label id="bankrow" class="row">Chuyển khoản<input class="money" type="number" min="0" id="bank" placeholder="0"></label>
                <label id="cashrow" class="row">Khách đưa<input class="money" type="number" min="0" id="given"></label>
                <div class="flex" id="quick">
                    <button data-money="0">Vừa đủ</button><button data-money="100000">100k</button><button data-money="200000">200k</button><button data-money="500000">500k</button>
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
