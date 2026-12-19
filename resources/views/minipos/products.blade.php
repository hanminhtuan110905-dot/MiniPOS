@extends('minipos.layout')
@section('title',$stock?'Kho hàng':'Sản phẩm')
@section('content')
<section class="sheet ledger">
    <div class="report-head">
        <h1>{{ $stock?'Tồn kho':'Sản phẩm' }}</h1>
        <form class="filters report-query hide-print">
            @if(request('filter'))<input name="filter" type="hidden" value="{{ request('filter') }}">@endif
            <label class="lookup"><span>Tìm kiếm</span><input type="search" name="q" placeholder="Tên sản phẩm, mã SKU" value="{{ request('q') }}"></label>
            @foreach(['category'=>'Nhóm hàng','color'=>'Màu sắc','size'=>'Kích cỡ'] as $key=>$label)
                <label><span>{{ $label }}</span>
                    <select name="{{ $key }}" aria-label="{{ $label }}">
                        <option value="">Tất cả</option>
                        @foreach($options[$key] as $item)<option @selected(request($key)===$item)>{{ $item }}</option>@endforeach
                    </select>
                </label>
            @endforeach
            <button class="primary">Lọc</button><a href="{{ url()->current() }}">Xóa lọc</a>
        </form>
    </div>
    <x-sheet-tools>
        @if($store->can('manage'))
            <button class="primary" data-dialog="product" @if(request('new')) data-auto @endif><x-i name="Plus"/> Thêm sản phẩm</button>
            <button data-dialog="csv" @if(request("import")) data-auto @endif><x-i name="History"/> Nhập CSV</button>
            <a href="{{ route('catalog.csv',request()->only('filter','category','color','size','q')) }}" class="btn"><x-i name="Download"/> Xuất CSV</a>
        @endif
        <span class="sheet-meta"><x-i name="Warehouse"/> {{ $store->branch->warehouse }}</span>
    </x-sheet-tools>
    <div class="tabs product-tabs">
        @foreach([''=>'Đang bán','held'=>'Đang giữ','low'=>'Sắp hết','empty'=>'Hết hàng','inactive'=>'Ngừng bán'] as $k=>$name)
        <a class="{{ request('filter','')===$k?'on':'' }}" href="{{ request()->fullUrlWithQuery(['filter'=>$k?:null,'page'=>null]) }}">{{ $name }}</a>
        @endforeach
    </div>
    <div class="table">
    <table class="items-grid">
        <thead><tr><th>Mã SKU</th><th>Sản phẩm</th><th>Màu sắc</th><th>Size</th>
            @if($store->can('manage'))<th class="num">Giá vốn (₫)</th>@endif
            <th class="num">Giá bán (₫)</th><th class="num">Tồn thực tế</th><th class="num">Đang giữ</th><th class="num">Có thể bán</th><th>Thao tác</th>
        </tr>
        <tr class="sheet-total">
            <th>Tổng</th><td>{{ $products->total() }} mã hàng</td><td></td><td></td>
            @if($store->can('manage'))<td></td>@endif
            <td></td><td class="num">{{ (int)$totals->physical }}</td><td class="num">{{ (int)$totals->held }}</td>
            <td class="num">{{ $totals->physical-$totals->held }}</td><td></td>
        </tr></thead>
        <tbody>
        @forelse($products as $p)
        <tr>
            <td><a href="{{ route('card',$p->id) }}">{{ $p->sku }}</a></td>
            <td><b>{{ $p->name }}</b><small>{{ $p->category ?: $p->unit }}</small></td>
            <td><span data-swatch="{{ $p->color }}"></span>{{ $p->color??'—' }}</td>
            <td>{{ $p->size??'—' }}</td>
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
        <tr><td colspan="{{ $store->can('manage') ? 10 : 9 }}"><div class="empty tall"><x-i name="Package"/>Chưa có sản phẩm phù hợp
            @if(request()->hasAny(['filter','q','category','size','color']))<a href="{{ url()->current() }}">Xem toàn bộ sản phẩm</a>
            @elseif($store->can('manage'))<a class="btn primary" href="{{ route('products.index',['import'=>1]) }}">Nhập danh mục từ CSV</a>@endif
        </div></td></tr>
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
