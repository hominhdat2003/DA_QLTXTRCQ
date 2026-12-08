<!doctype html>
<html lang="vi">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Đăng nhập khách hàng · Nông Sản Xanh</title><link rel="stylesheet" href="{{ asset('css/app.css') }}"><link rel="stylesheet" href="{{ asset('css/catalog.css') }}"></head>
<body class="login-body"><main class="login-card">
    <a class="brand login-brand" href="{{ route('catalog.index') }}"><x-brand-mark /><span><b>Nông Sản Xanh</b><small>Khu vực khách hàng</small></span></a>
    <h1>Đăng nhập khách hàng</h1><p class="muted">Đăng nhập để đặt hàng và theo dõi hóa đơn của bạn.</p>
    @if ($errors->any())<div class="alert alert-error" role="alert">{{ $errors->first() }}</div>@endif
    <form method="post" action="{{ route('customer.login.store') }}" class="stack-form">@csrf
        <label>Email<input type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username"></label>
        <label>Mật khẩu<input type="password" name="password" required autocomplete="current-password"></label>
        <label class="checkbox-label"><input type="checkbox" name="remember" value="1"> Ghi nhớ đăng nhập</label>
        <button class="button button-primary button-wide">Đăng nhập</button>
    </form>
    <p class="login-note">Chưa có tài khoản? <a href="{{ route('customer.register') }}">Đăng ký tại đây</a>.</p>
    <p class="login-note"><a href="{{ route('catalog.index') }}">← Quay lại cửa hàng</a></p>
</main></body></html>
