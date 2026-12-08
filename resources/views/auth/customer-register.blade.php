<!doctype html>
<html lang="vi">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Đăng ký khách hàng · Nông Sản Xanh</title><link rel="stylesheet" href="{{ asset('css/app.css') }}"><link rel="stylesheet" href="{{ asset('css/catalog.css') }}"></head>
<body class="login-body"><main class="login-card">
    <a class="brand login-brand" href="{{ route('catalog.index') }}"><x-brand-mark /><span><b>Nông Sản Xanh</b><small>Khu vực khách hàng</small></span></a>
    <h1>Tạo tài khoản khách hàng</h1><p class="muted">Tài khoản giúp bạn đặt hàng và xem lại đơn hàng của mình.</p>
    @if ($errors->any())<div class="alert alert-error" role="alert">{{ $errors->first() }}</div>@endif
    <form method="post" action="{{ route('customer.register.store') }}" class="stack-form">@csrf
        <label>Họ và tên<input name="name" value="{{ old('name') }}" required maxlength="120" autocomplete="name"></label>
        <label>Email<input type="email" name="email" value="{{ old('email') }}" required maxlength="255" autocomplete="email"></label>
        <label>Số điện thoại<input name="phone" value="{{ old('phone') }}" maxlength="30" autocomplete="tel"></label>
        <label>Địa chỉ nhận hàng<textarea name="delivery_address" rows="2" maxlength="500" autocomplete="street-address">{{ old('delivery_address') }}</textarea></label>
        <label>Mật khẩu<input type="password" name="password" required minlength="8" autocomplete="new-password"></label>
        <label>Xác nhận mật khẩu<input type="password" name="password_confirmation" required minlength="8" autocomplete="new-password"></label>
        <button class="button button-primary button-wide">Tạo tài khoản</button>
    </form>
    <p class="login-note">Đã có tài khoản? <a href="{{ route('customer.login') }}">Đăng nhập</a>.</p>
</main></body></html>
