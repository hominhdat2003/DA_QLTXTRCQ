<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Truy xuất nguồn gốc') · {{ config('app.name') }}</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <link rel="stylesheet" href="{{ asset('css/catalog.css') }}">
    <script src="{{ asset('js/traceability-chatbot.js') }}" defer></script>
</head>
<body class="public-body">
<header class="public-header"><a class="brand" href="{{ route('catalog.index') }}"><x-brand-mark /><span><b>Nông Sản Xanh</b><small>Minh bạch từ nông trại</small></span></a><nav class="public-nav" aria-label="Điều hướng công khai"><a href="{{ route('catalog.index') }}">Sản phẩm</a><a href="{{ route('cart.index') }}">Giỏ hàng ({{ count(session('cart', [])) }})</a><a href="{{ route('traceability.show') }}">Truy xuất nguồn gốc</a>@auth @if (auth()->user()->role === 'customer')<a href="{{ route('customer.orders.index') }}">Đơn hàng của tôi</a><form method="post" action="{{ route('customer.logout') }}">@csrf<button class="button button-outline">Đăng xuất</button></form>@else<a class="button button-outline" href="{{ route('dashboard') }}">Khu quản trị</a>@endif @else<a href="{{ route('customer.login') }}">Đăng nhập khách</a><a class="button button-outline" href="{{ route('customer.register') }}">Đăng ký</a><a class="button button-outline" href="{{ route('login') }}">Nhân viên</a>@endauth</nav></header>
<main class="public-main">@yield('content')</main>
<footer class="public-footer">Đồ án quản lí thông tin sản phẩm và truy xuất nguồn gốc nông sản · Dữ liệu minh họa</footer>
<aside class="trace-chat" data-trace-chat>
    <section id="trace-chat-panel" class="trace-chat-panel" data-chat-panel hidden aria-label="Trợ lý truy xuất nguồn gốc">
        <header class="trace-chat-header">
            <div><strong>Trợ lý truy xuất</strong><small>Tra cứu từ dữ liệu công khai</small></div>
            <button type="button" class="trace-chat-close" data-chat-close aria-label="Đóng hộp chat">×</button>
        </header>
        <div class="trace-chat-messages" data-chat-messages aria-live="polite">
            <p class="trace-chat-message trace-chat-answer">Xin chào! Hãy hỏi về vùng trồng, ngày thu hoạch, hạn sử dụng, chứng nhận hoặc hành trình. Bạn có thể nhập tên sản phẩm hoặc SKU.</p>
        </div>
        <form class="trace-chat-form" data-chat-form>
            <label class="sr-only" for="trace-chat-question">Câu hỏi về nguồn gốc sản phẩm</label>
            <input id="trace-chat-question" name="question" maxlength="500" placeholder="Ví dụ: Cà chua bi trồng ở đâu?" required>
            <button type="submit" class="button button-primary">Gửi</button>
        </form>
        <p class="trace-chat-note">Chỉ trả lời theo thông tin đã ghi nhận; không thay thế kiểm định độc lập.</p>
    </section>
    <button type="button" class="trace-chat-toggle" data-chat-toggle aria-expanded="false" aria-controls="trace-chat-panel">
        <span aria-hidden="true">⌕</span> Hỏi truy xuất
    </button>
</aside>
</body>
</html>
