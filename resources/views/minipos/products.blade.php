@extends('minipos.layout')
@section('title',$stock?'Kho hàng':'Sản phẩm')
@section('content')
<div class="title">
    <h1>{{ $stock?'Tồn kho':'Sản phẩm' }}</h1>
    <div class="flex">
        @if($stock)<span class="flex"><x-i name="Warehouse"/> {{ $store->branch->warehouse }}</span>@endif
        @if($store->can('manage') && !$stock)
            <button data-dialog="csv">Nhập CSV</button>
            <a href="{{ route('catalog.csv',request()->only('filter','category','q')) }}" class="btn"><x-i name="Download"/> Xuất CSV</a>
        @endif
        @if($store->can('manage'))<button class="good" data-dialog="product" @if(request('new')) data-auto @endif><x-i name="Plus"/> Thêm sản phẩm</button>@endif
    </div>
</div>
<section>
    <div class="tabs">
        @foreach([''=>'Đang bán','held'=>'Đang giữ hàng','low'=>'Sắp hết','empty'=>'Hết hàng','inactive'=>'Ngừng bán'] as $k=>$name)
        <a class="{{ request('filter','')===$k?'on':'' }}" href="{{ request()->fullUrlWithQuery(['filter'=>$k?:null,'page'=>null]) }}">{{ $name }}</a>
        @endforeach
    </div>
    <form class="filters">
        @if(request('filter'))<input name="filter" type="hidden" value="{{ request('filter') }}">@endif
        <label class="search"><x-i name="Search"/><input type="search" name="q" placeholder="Tên, SKU, màu sắc, size" value="{{ request('q') }}"></label>
        <select name="category" aria-label="Nhóm hàng">
            <option value="">Tất cả nhóm hàng</option>
            @foreach($categories as $cat)<option @selected(request('category')===$cat)>{{ $cat }}</option>@endforeach
        </select>
        <button class="primary"><x-i name="Filter"/> Lọc</button><a href="{{ url()->current() }}">Xóa lọc</a>
    </form>
    @if($stock)
        <div class="totals flex">Tồn thực tế <b>{{ (int)$totals->physical }}</b> Đang giữ <b>{{ (int)$totals->held }}</b> Có thể bán <b class="green">{{ $totals->physical-$totals->held }}</b></div>
    @endif
    <div class="table">
    <table>
        <thead><tr><th>Mã SKU</th><th>Tên sản phẩm</th><th>Nhóm hàng</th>
            @if($store->can('manage'))<th class="num">Giá vốn (₫)</th>@endif
            <th class="num">Giá bán (₫)</th><th class="num">Tồn</th><th class="num">Đang giữ</th><th class="num">Có thể bán</th><th>Thao tác</th>
        </tr></thead>
        <tbody>
        @forelse($products as $p)
        <tr>
            <td><a href="{{ route('card',$p->id) }}">{{ $p->sku }}</a></td>
            <td><b>{{ $p->name }}</b><small>{{ implode(' · ',array_filter([$p->color,$p->size,$p->unit])) }}</small></td>
            <td>{{ $p->category?:'—' }}</td>
            @if($store->can('manage'))<td class="num">{{ number_format($p->cost,0,',','.') }}</td>@endif
            <td class="num">{{ number_format($p->price,0,',','.') }}</td><td class="num">{{ $p->stock_on_hand }}</td>
            <td class="num"><a href="{{ route('card',$p->id) }}">{{ $p->reserved }}</a></td>
            <td class="num"><strong class="{{ $p->available>5?'green':($p->available?'amber':'danger') }}">{{ $p->available }}</strong></td>
            <td><div class="flex">
                @if($store->can('stock'))<button data-dialog="restock" data-url="{{ route('products.restock',$p->id) }}" data-label="{{ $p->label }}">Nhập kho</button>@endif
                @if($store->can('manage'))<button data-dialog="product" data-url="{{ route('products.store',$p->id) }}" data-fill="{{ json_encode($p->only(['name','sku','category','unit','price','color','size'])+['active'=>(int)$p->active]) }}">Sửa</button>@endif
                <a href="{{ route('card',$p->id) }}">Thẻ kho</a>
            </div></td>
        </tr>
        @empty
        <tr><td colspan="9"><div class="empty tall"><x-i name="Package"/>Chưa có sản phẩm phù hợp</div></td></tr>
        @endforelse
        </tbody>
    </table></div>
    <x-pager :data="$products" label="mã hàng"/>
</section>
@if($store->can('manage'))
<dialog id="csv">
    <h2>Nhập danh mục sản phẩm<button data-close><x-i name="X"/></button></h2>
    <form class="pad stack" method="post" enctype="multipart/form-data" action="{{ route('catalog.preview') }}">
        <x-fields/>
        <p>Chọn CSV UTF-8, tối đa 1.000 dòng và 2 MB. Chỉ thêm mã mới. Cột giá và số lượng dùng số nguyên, không có dấu phân cách.</p>
        <a href="{{ route('catalog.csv',['sample'=>1]) }}">Tải file mẫu</a>
        <input name="catalog" type="file" accept=".csv" required>
        <button class="primary">Xem trước</button>
    </form>
</dialog>
<dialog id="product">
    <h2>Thông tin sản phẩm<button data-close><x-i name="X"/></button></h2>
    <form method="post" class="pad stack" action="{{ route('products.store') }}"><x-fields/>
        <label>Tên sản phẩm<input name="name" required maxlength="165"></label>
        <div class="pair"><label>Nhóm hàng<input name="category" list="cats" maxlength="100"></label><label>Đơn vị tính<input name="unit" required value="cái"></label></div>
        <datalist id="cats">@foreach($categories as $cat)<option value="{{ $cat }}"></option>@endforeach</datalist>
        <div class="pair">
            <label>Giá bán (₫)<input type="number" min="0" max="1000000000" name="price" required></label>
            <label data-new>Giá nhập (₫)<input type="number" name="cost" min="0" value="0"></label>
            <label data-edit>Trạng thái<select name="active"><option value="1">Đang bán</option><option value="0">Ngừng bán</option></select></label>
        </div>
        <label>Mã SKU / mã vạch<input name="sku" maxlength="80" placeholder="Tạo tự động nếu chỉ thêm 1 mã"></label>
        <div class="pair"><label>Màu sắc<input name="color" maxlength="40" placeholder="Đen"></label><label>Kích cỡ<input name="size" maxlength="32" placeholder="M"></label></div>
        <div data-new class="stack">
            <label>Tồn ban đầu<input name="stock_on_hand" type="number" min="0" value="0" required></label>
            <div id="variants" class="stack"></div>
            <button type="button" id="more"><x-i name="Plus"/> Thêm màu / size cùng giá</button>
        </div>
        <button class="primary">Lưu sản phẩm</button>
    </form>
</dialog>
@endif
@if($store->can('stock'))
<dialog id="restock">
    <h2>Nhập kho<button data-close><x-i name="X"/></button></h2>
    <form method="post" class="stack pad"><x-fields/>
        <strong data-caption></strong>
        <label>Số lượng nhập<input name="quantity" type="number" min="1" max="1000000" required></label>
        <label>Giá nhập mỗi đơn vị (₫)<input name="cost" type="number" min="0" placeholder="Giữ giá vốn nếu để trống"></label>
        <label>Nhà cung cấp / ghi chú<input name="note" maxlength="200"></label><button class="primary">Xác nhận nhập</button>
    </form>
</dialog>
@endif
@endsection
