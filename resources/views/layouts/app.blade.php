<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Tổng quan') · {{ config('app.name') }}</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <script src="{{ asset('js/app.js') }}" defer></script>
</head>
<body>
<div class="shell">
    <aside class="sidebar">
        <a class="brand" href="{{ route('dashboard') }}"><x-brand-mark /><span><b>Nông Sản Xanh</b><small>Quản lí chuỗi cung ứng</small></span></a>
        <div class="nav-caption">Không gian làm việc</div>
        <nav class="navigation" aria-label="Điều hướng">
            <a class="{{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}"><span>⌂</span>Tổng quan</a>
            <a class="{{ request()->routeIs('san-pham.*') ? 'active' : '' }}" href="{{ route('san-pham.index') }}"><span>▦</span>Sản phẩm</a>
            <a href="{{ route('catalog.index') }}" target="_blank" rel="noopener"><span>↗</span>Danh mục công khai</a>
            @if (auth()->user()->isAdmin())
            <a class="{{ request()->routeIs('danh-muc.*') ? 'active' : '' }}" href="{{ route('danh-muc.index') }}"><span>☷</span>Quản lí danh mục</a>
            <a class="{{ request()->routeIs('khach-hang-quan-tri.*') ? 'active' : '' }}" href="{{ route('khach-hang-quan-tri.index') }}"><span>♙</span>Khách hàng</a>
            <a class="{{ request()->routeIs('bao-cao-ban-hang') ? 'active' : '' }}" href="{{ route('bao-cao-ban-hang') }}"><span>▤</span>Báo cáo bán hàng</a>
            @endif
            <a class="{{ request()->routeIs('nha-cung-cap.*') ? 'active' : '' }}" href="{{ route('nha-cung-cap.index') }}"><span>♧</span>Nhà cung cấp</a>
            <a class="{{ request()->routeIs('hoa-don.*') ? 'active' : '' }}" href="{{ route('hoa-don.index') }}"><span>▤</span>Hóa đơn nhập</a>
            <a class="{{ request()->routeIs('don-hang-quan-tri.*') ? 'active' : '' }}" href="{{ route('don-hang-quan-tri.index') }}"><span>🛒</span>Đơn bán hàng</a>
            <a href="{{ route('traceability.show') }}"><span>⌕</span>Truy xuất nguồn gốc</a>
        </nav>
        <div class="sidebar-bottom">
            <div class="help-card"><b>Dữ liệu có nguồn gốc</b><p>Mỗi hóa đơn nhập sẽ tạo lô hàng và mã truy xuất riêng.</p><a href="{{ route('traceability.show') }}">Tra cứu lô hàng →</a></div>
            <div class="user-card"><span class="avatar">{{ mb_substr(auth()->user()->name, 0, 1) }}</span><span><b>{{ auth()->user()->name }}</b><small>{{ auth()->user()->isAdmin() ? 'Quản trị viên' : 'Nhân viên' }}</small></span>
                <form method="post" action="{{ route('logout') }}">@csrf<button class="logout" title="Đăng xuất" aria-label="Đăng xuất">↪</button></form>
            </div>
        </div>
    </aside>
    <main class="main">
        <header class="topbar"><div class="breadcrumb">Nông Sản Xanh <span>/</span> @yield('breadcrumb', 'Tổng quan')</div><div class="top-date">{{ now()->translatedFormat('l, d/m/Y') }}</div></header>
        <div class="content">
            @if (session('success'))<div class="alert alert-success" role="status">{{ session('success') }}</div>@endif
            @if (session('error'))<div class="alert alert-error" role="alert">{{ session('error') }}</div>@endif
            @yield('content')
        </div>
    </main>
</div>
</body>
</html>
