@extends('layouts.public')
@section('title', 'Giỏ hàng')
@section('content')
<section class="sales-page-heading"><span class="eyebrow">ĐẶT HÀNG TRỰC TUYẾN</span><h1>Giỏ hàng của bạn</h1><p>Kiểm tra sản phẩm trước khi gửi đơn. Tồn kho được xác nhận lại khi đặt hàng.</p></section>
@if ($errors->any())<div class="catalog-form-error" role="alert">{{ $errors->first() }}</div>@endif
@php($subtotal = 0)
@forelse ($cart as $productId => $quantity)
    @php($product = $products->get($productId))
    @if ($product)
        @php($lineTotal = round((float) $quantity * (float) $product->sale_price, 2))
        @php($subtotal += $lineTotal)
        <article class="cart-line">
            <div class="cart-product"><span class="catalog-produce-icon" aria-hidden="true">❧</span><div><a href="{{ route('catalog.show', $product->sku) }}"><strong>{{ $product->name }}</strong></a><small>{{ $product->sku }} · {{ number_format((float) $product->sale_price, 0, ',', '.') }} đ / {{ $product->unit }}</small>@if (!$product->is_active || (float) $product->sale_price <= 0 || (float) $product->available_quantity < (float) $quantity)<span class="catalog-form-error">Giỏ hàng cần kiểm tra lại tình trạng/giá của sản phẩm.</span>@endif</div></div>
            <form method="post" action="{{ route('cart.update', $product) }}" class="cart-quantity-form">@csrf @method('PUT')<label class="sr-only" for="qty-{{ $product->id }}">Số lượng</label><input id="qty-{{ $product->id }}" name="quantity" type="number" min="0.001" max="999999" step="0.001" value="{{ $quantity }}" required><button class="button button-outline">Cập nhật</button></form>
            <strong class="cart-line-total">{{ number_format($lineTotal, 0, ',', '.') }} đ</strong>
            <form method="post" action="{{ route('cart.destroy', $product) }}">@csrf @method('DELETE')<button class="table-action danger-text">Xóa</button></form>
        </article>
    @else
        <article class="cart-line"><div>Sản phẩm trong giỏ không còn được bán.</div><form method="post" action="{{ route('cart.destroy', $productId) }}">@csrf @method('DELETE')<button class="table-action danger-text">Xóa</button></form></article>
    @endif
@empty
    <div class="catalog-empty"><span aria-hidden="true">▱</span><strong>Giỏ hàng đang trống</strong><p>Chọn sản phẩm trong danh mục để bắt đầu đặt hàng.</p><a class="button button-primary" href="{{ route('catalog.index') }}">Xem sản phẩm</a></div>
@endforelse
@if ($cart !== [])
    <section class="cart-summary"><div><span>Tạm tính</span><strong>{{ number_format($subtotal, 0, ',', '.') }} đ</strong><small>Chưa bao gồm phí giao hàng (nếu có). Cửa hàng sẽ xác nhận khi tiếp nhận đơn.</small></div><a class="button button-primary" href="{{ route('checkout.create') }}">Tiếp tục đặt hàng</a></section>
@endif
@endsection
