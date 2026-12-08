@extends('layouts.public')
@section('title', 'Thông tin đặt hàng')
@section('content')
<div class="catalog-back"><a href="{{ route('cart.index') }}">← Quay lại giỏ hàng</a></div>
<section class="sales-page-heading"><span class="eyebrow">HOÀN TẤT ĐẶT HÀNG</span><h1>Thông tin nhận hàng</h1><p>Đơn sẽ ở trạng thái chờ xác nhận. Website chưa tích hợp thanh toán trực tuyến.</p></section>
@if ($errors->any())<div class="catalog-form-error" role="alert">{{ $errors->first() }}</div>@endif
<div class="checkout-grid">
    <form method="post" action="{{ route('checkout.store') }}" class="checkout-form">
        @csrf
        <label>Tên người nhận <span>*</span><input name="customer_name" value="{{ old('customer_name', auth()->user()->name) }}" maxlength="120" required autocomplete="name">@error('customer_name')<small>{{ $message }}</small>@enderror</label>
        <label>Số điện thoại liên hệ <span>*</span><input name="customer_phone" value="{{ old('customer_phone', auth()->user()->phone) }}" maxlength="30" required autocomplete="tel" inputmode="tel">@error('customer_phone')<small>{{ $message }}</small>@enderror</label>
        <label>Địa chỉ nhận hàng <span>*</span><textarea name="delivery_address" rows="3" maxlength="500" required autocomplete="street-address">{{ old('delivery_address', auth()->user()->delivery_address) }}</textarea>@error('delivery_address')<small>{{ $message }}</small>@enderror</label>
        <div class="checkout-privacy"><strong>Bảo vệ thông tin cá nhân</strong><p>Số điện thoại và địa chỉ chỉ dùng để cửa hàng xử lí đơn, không xuất hiện trên trang hóa đơn/QR công khai.</p></div>
        <button class="button button-primary">Gửi đơn đặt hàng</button>
    </form>
    <aside class="checkout-summary"><h2>Đơn hàng</h2>@php($total = 0)
        @foreach ($cart as $productId => $quantity)
            @php($product = $products->get($productId))
            @if ($product)
                @php($lineTotal = round((float) $quantity * (float) $product->sale_price, 2))
                @php($total += $lineTotal)
                <div class="checkout-line"><span>{{ $product->name }}<small>{{ number_format((float) $quantity, 3) }} {{ $product->unit }} × {{ number_format((float) $product->sale_price, 0, ',', '.') }} đ</small></span><strong>{{ number_format($lineTotal, 0, ',', '.') }} đ</strong></div>
            @endif
        @endforeach
        <div class="checkout-total"><span>Tổng cộng</span><strong>{{ number_format($total, 0, ',', '.') }} đ</strong></div>
        <small>Giá/đơn hàng được ghi nhận tại thời điểm đặt. Hóa đơn website là chứng từ tham khảo, không thay thế hóa đơn điện tử thuế.</small>
    </aside>
</div>
@endsection
