@extends('minipos.layout')
@section('title','Xem trước danh mục')
@section('content')
<div class="title"><h1>Nhập danh mục</h1><a href="{{ route('products.index') }}">Hủy và quay lại</a></div>
<section>
    <h2>{{ count($rows) }} dòng hợp lệ <small>Hiển thị tối đa 20 dòng đầu</small></h2>
    <div class="table"><table>
        <thead><tr><th>Dòng</th><th>SKU</th><th>Sản phẩm</th><th>Giá vốn</th><th>Giá bán</th><th>Tồn</th></tr></thead>
        <tbody>
        @foreach(array_slice($rows,0,20,true) as $n=>$p)
            <tr><td>{{ $n }}</td><td>{{ $p['sku'] }}</td><td>{{ $p['name'] }} {{ $p['color'] }} {{ $p['size'] }}</td><td>{{ $p['cost'] }}</td><td>{{ $p['price'] }}</td><td>{{ $p['stock_on_hand'] }}</td></tr>
        @endforeach
        </tbody>
    </table></div>
    @if($rows)
    <form method="post" action="{{ route('catalog.commit') }}" class="pad row">
        <x-fields/><input name="token" type="hidden" value="{{ $token }}">
        <small>Phiên nhập có hiệu lực trong 15 phút.</small>
        <button class="primary">Nhập {{ count($rows) }} dòng hợp lệ</button>
    </form>
    @endif
</section>
@if($issues)
<section><h2>{{ count($issues) }} dòng bị bỏ qua</h2>
    <div class="pad">@foreach($issues as $n=>$why)<p>Dòng {{ $n }} · {{ $why }}</p>@endforeach</div>
</section>
@endif
@endsection
