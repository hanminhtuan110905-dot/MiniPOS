<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title') · MiniPOS</title>
    <link rel="stylesheet" href="{{ asset('retail/style.css') }}?v=grid3">
    <link rel="stylesheet" href="{{ asset('retail/workspace.css') }}?v=grid3">
    <script defer src="{{ asset('retail/app.js') }}?v=grid3"></script>
    <link rel="stylesheet" href="{{ asset('retail/sheets.css') }}?v=grid3">
    <script defer src="{{ asset('retail/sheets.js') }}?v=grid3"></script>
    @stack('head')
</head>
<body class="{{ isset($store) ? 'work' : 'entry' }} {{ request()->routeIs('pos') ? 'till' : '' }}">
@if(isset($store))
<header>
    <button id="nav-toggle" aria-label="Menu" aria-controls="main-menu" class="plain"><x-i name="Menu"/></button>
    <x-brand/>
    <form class="global" action="{{ route('orders.index') }}">
        <select aria-label="Tìm trong" id="scope">
            <option value="{{ route('orders.index') }}">Đơn hàng</option>
            <option value="{{ route('products.index') }}">Sản phẩm</option>
            @if($store->can('sell'))<option value="{{ route('customers') }}">Khách hàng</option>@endif
        </select>
        <input type="search" name="q" placeholder="Mã đơn, tên khách, SĐT" aria-label="Tìm nhanh" required>
        <button class="plain" aria-label="Tìm"><x-i name="Search"/></button>
    </form>
    @php
        $links = [
            'pos' => [
                ['Bán tại quầy', 'pos', []],
                ['Tạo đơn COD', 'pos', ['cod'=>1]],
            ],
            'orders.index' => [
                ['Tất cả đơn hàng', 'orders.index', []],
                ['Chờ xác nhận', 'orders.index', ['status'=>'awaiting_confirmation']],
                ['Chờ xuất kho', 'orders.index', ['status'=>'ready']],
                ['Đã xuất kho', 'orders.index', ['status'=>'dispatched']],
                ['Đơn còn nợ', 'orders.index', ['pay'=>'debt']],
                ['Đã trả hàng', 'orders.index', ['status'=>'returned']],
            ],
            'products.index' => [
                ['Danh sách sản phẩm', 'products.index', []],
                ['Thêm sản phẩm', 'products.index', ['new'=>1], 'manage'],
                ['Nhập file CSV', 'products.index', ['import'=>1], 'manage'],
                ['Ngừng bán', 'products.index', ['filter'=>'inactive']],
            ],
            'inventory' => [
                ['Tồn kho', 'inventory', []],
                ['Đang giữ hàng', 'inventory', ['filter'=>'held']],
                ['Sắp hết hàng', 'inventory', ['filter'=>'low']],
                ['Hết hàng', 'inventory', ['filter'=>'empty']],
            ],
            'reports.staff' => [
                ['Doanh thu theo nhân viên', 'reports.staff', []],
                ['Thực thu theo thu ngân', 'reports.staff', ['by'=>'cashier']],
                ['Thu tiền theo kênh', 'dashboard', []],
            ],
            'customers' => [
                ['Danh sách khách hàng', 'customers', []],
                ['Thêm khách hàng', 'customers', ['new'=>1]],
            ],
        ];
    @endphp
    <nav id="main-menu" aria-label="Chức năng">
        @foreach([
            ['dashboard','Tổng quan','manage','LayoutDashboard','dashboard'],
            ['products.index','Sản phẩm',null,'Package','products.*','catalog.*'],
            ['inventory','Kho hàng',null,'Warehouse','inventory','card'],
            ['pos','Kênh bán','sell','ShoppingCart','pos'],
            ['orders.index','Đơn hàng',null,'ReceiptText','orders.*'],
            ['customers','Khách hàng','sell','UserRound','customers'],
            ['reports.staff','Báo cáo','manage','ChartNoAxesCombined','reports.*'],
            ['team','Cài đặt','team','Settings','team'],
        ] as $menu)
            @continue($menu[2] && !$store->can($menu[2]))
            @php($active = request()->routeIs(...array_slice($menu,4)))
            <div @class(['nav-item','current'=>$active])>
                <a @if($active) aria-current="page" @endif href="{{ route($menu[0]) }}"><x-i :name="$menu[3]"/> {{ $menu[1] }}</a>
                @isset($links[$menu[0]])
                    <button class="nav-more" aria-label="Mở mục {{ $menu[1] }}" aria-controls="submenu-{{ $loop->index }}" aria-expanded="false"><x-i name="ChevronDown"/></button>
                    <div class="submenu" id="submenu-{{ $loop->index }}" hidden>
                        @foreach($links[$menu[0]] as $link)
                            @continue(isset($link[3]) && !$store->can($link[3]))
                            <a href="{{ route($link[1], $link[2]) }}">{{ $link[0] }}</a>
                        @endforeach
                    </div>
                @endisset
            </div>
        @endforeach
        <span class="branch"><x-i name="MapPin"/> {{ $store->branch->name }}</span>
    </nav>
    <a class="shop-link" href="{{ route('shops.index') }}" title="Đổi cửa hàng">
        <x-i name="Store"/><span>{{ $store->shop->name }}</span><x-i name="ChevronDown"/>
    </a>
    <div class="tools">
        @if($store->can('sell') && !request()->routeIs('pos'))
            <a class="btn good" href="{{ route('pos') }}"><x-i name="Plus"/> Bán tại quầy</a>
        @elseif(request()->routeIs('pos'))
            <a class="btn" href="{{ route('orders.index') }}"><x-i name="History"/> Đơn hàng</a>
        @endif
        <details class="profile">
            <summary><span class="avatar">{{ mb_strtoupper(mb_substr($store->user->name,0,1)) }}</span><b>{{ $store->user->name }}</b><x-i name="ChevronDown"/></summary>
            <div class="dropdown">
                <strong>{{ $store->user->name }}</strong>
                <small>{{ $store::ROLES[$store->role] }} · {{ $store->branch->name }}</small>
                <a href="{{ route('shops.index') }}"><x-i name="Store"/> {{ $store->shop->name }} · Đổi cửa hàng</a>
                <form method="post" action="{{ route('logout') }}">@csrf<button class="plain danger">Đăng xuất</button></form>
            </div>
        </details>
    </div>
</header>
@else
<header class="entry-bar">
    <x-brand/>
    @auth
        <form method="post" action="{{ route('logout') }}">@csrf<button>Đăng xuất</button></form>
    @else
        <a href="{{ route('login') }}">Đăng nhập</a>
        <a href="{{ route('register') }}">Tạo tài khoản</a>
    @endauth
</header>
@endif
<main>
    @if(session('ok'))<div class="notice" role="status"><x-i name="CheckCircle2"/> {{ session('ok') }}</div>@endif
    @if($errors->any())<div class="notice error" role="alert">{{ $errors->first() }}</div>@endif
    @yield('content')
</main>
</body>
</html>
