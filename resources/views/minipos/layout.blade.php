<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title') · MiniPOS</title>
    <link rel="stylesheet" href="{{ asset('retail/style.css') }}">
    <script defer src="{{ asset('retail/app.js') }}"></script>
    @stack('head')
</head>
<body class="{{ isset($store) ? 'work' : 'entry' }}">
@if(isset($store))
<header>
    <x-brand/>
    <nav aria-label="Chức năng">
        @foreach([
            ['dashboard','Tổng quan','manage','dashboard'],
            ['products.index','Sản phẩm',null,'products.*'],
            ['inventory','Kho hàng',null,'inventory','card'],
            ['orders.index','Đơn hàng',null,'orders.*'],
            ['customers','Khách hàng','sell','customers'],
            ['team','Cài đặt','team','team'],
        ] as $menu)
            @if(!$menu[2] || $store->can($menu[2]))
                <a class="{{ request()->routeIs(...array_slice($menu,3)) ? 'current':'' }}" href="{{ route($menu[0]) }}">{{ $menu[1] }}</a>
            @endif
        @endforeach
    </nav>
    <div class="tools">
        @if($store->can('sell') && !request()->routeIs('pos'))
            <a class="btn primary" href="{{ route('pos') }}"><x-i name="Monitor"/> Bán hàng</a>
        @endif
        <details class="profile">
            <summary><span class="avatar">{{ mb_strtoupper(mb_substr($store->user->name,0,1)) }}</span><b>{{ $store->shop->name }}</b><x-i name="ChevronDown"/></summary>
            <div class="dropdown">
                <strong>{{ $store->user->name }}</strong>
                <small>{{ $store::ROLES[$store->role] }} · {{ $store->branch->name }}</small>
                <a href="{{ route('shops.index') }}"><x-i name="Store"/> Đổi / thêm cửa hàng</a>
                <form method="post" action="{{ route('logout') }}">@csrf<button class="plain danger">Đăng xuất</button></form>
            </div>
        </details>
    </div>
</header>
@endif
<main>
    @if(session('ok'))<div class="notice" role="status"><x-i name="CheckCircle2"/> {{ session('ok') }}</div>@endif
    @if($errors->any())<div class="notice error" role="alert">{{ $errors->first() }}</div>@endif
    @yield('content')
</main>
</body>
</html>
