<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Đăng nhập · Nông Sản Xanh</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="login-body">
<main class="login-card">
    <a class="brand login-brand" href="{{ route('login') }}"><x-brand-mark /><span><b>Nông Sản Xanh</b><small>Hệ thống quản lí và truy xuất</small></span></a>
    <h1>Chào mừng trở lại</h1><p class="muted">Đăng nhập để quản lí nông sản và hóa đơn.</p>
    @if ($errors->any())<div class="alert alert-error" role="alert">{{ $errors->first() }}</div>@endif
    <form method="post" action="{{ route('login.store') }}" class="stack-form">@csrf
        <label>Email<input type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username"></label>
        <label>Mật khẩu<input type="password" name="password" required autocomplete="current-password"></label>
        <label class="checkbox-label"><input type="checkbox" name="remember" value="1"> Ghi nhớ đăng nhập</label>
        <button class="button button-primary button-wide">Đăng nhập</button>
    </form>
    <p class="login-note">Hệ thống dành cho nhân viên cửa hàng được cấp tài khoản.</p>
</main>
</body>
</html>
