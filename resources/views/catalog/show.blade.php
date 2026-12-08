@extends('layouts.public')
@section('title', $product->name)
@section('content')
<div class="catalog-back"><a href="{{ route('catalog.index') }}">← Quay lại danh mục sản phẩm</a></div>
<section class="catalog-detail">
    <div class="catalog-detail-visual"><x-product-illustration :product="$product" /><small>{{ $product->category }}</small></div>
    <div class="catalog-detail-copy">
        <span class="eyebrow">THÔNG TIN SẢN PHẨM</span>
        <h1>{{ $product->name }}</h1>
        <div class="catalog-detail-meta"><span>Mã sản phẩm <strong>{{ $product->sku }}</strong></span><span>Nhóm hàng <strong>{{ $product->category }}</strong></span><span>Đơn vị <strong>{{ $product->unit }}</strong></span></div>
        <p>{{ $product->description ?: 'Sản phẩm đang được cửa hàng quản lí trong danh mục nông sản.' }}</p>
        @if ((float) $product->sale_price > 0)
            <div class="catalog-product-price">{{ number_format((float) $product->sale_price, 0, ',', '.') }} đ <small>/ {{ $product->unit }}</small></div>
        @endif
        @if ($canPurchase)
            <form method="post" action="{{ route('cart.store') }}" class="catalog-buy-form">
                @csrf
                <input type="hidden" name="product_id" value="{{ $product->id }}">
                <label for="purchase-quantity">Số lượng ({{ $product->unit }})</label>
                <input id="purchase-quantity" name="quantity" type="number" min="0.001" max="999999" step="0.001" value="1" required>
                <button class="button button-primary">Thêm vào giỏ hàng</button>
            </form>
        @else
            <span class="badge badge-gray">{{ (float) $product->sale_price > 0 ? 'Tạm hết hàng' : 'Chưa mở bán trực tuyến' }}</span>
        @endif
        @error('cart')<p class="catalog-form-error">{{ $message }}</p>@enderror
        <a class="button button-primary" href="{{ route('traceability.show', ['code' => $product->sku]) }}">Xem thông tin truy xuất <span aria-hidden="true">→</span></a>
        <small class="catalog-detail-hint">Tồn kho chính xác không được công khai. Đơn đặt hàng sẽ giữ hàng theo lô trong hệ thống; cửa hàng sẽ xác nhận và liên hệ theo số điện thoại khách cung cấp.</small>
    </div>
</section>

<section class="catalog-batches">
    <div class="catalog-section-heading"><div><span class="eyebrow">TRUY XUẤT THEO LÔ</span><h2>Các lô được ghi nhận</h2></div></div>
    @if ($batches->isNotEmpty())
        <div class="catalog-batch-list">
            @foreach ($batches as $batch)
                <article class="catalog-batch">
                    <div><strong>{{ $batch->origin ?: 'Chưa cập nhật vùng trồng' }}</strong><span>Mã lô {{ $batch->code }}</span></div>
                    <div class="catalog-batch-dates"><span>Thu hoạch: {{ $batch->harvested_at?->format('d/m/Y') ?? 'Chưa cập nhật' }}</span><span>Hạn sử dụng: {{ $batch->expires_at?->format('d/m/Y') ?? 'Chưa cập nhật' }}</span></div>
                    <a class="button button-outline" href="{{ route('traceability.show', ['code' => $batch->trace_code]) }}">Xem hành trình lô →</a>
                </article>
            @endforeach
        </div>
    @else
        <div class="catalog-empty compact"><strong>Chưa có lô truy xuất cho sản phẩm này</strong><p>Cửa hàng chưa ghi nhận lô hàng có mã truy xuất công khai.</p></div>
    @endif
</section>
<section class="catalog-disclaimer"><strong>Lưu ý</strong><p>Thông tin vùng trồng và hành trình do đơn vị tham gia chuỗi cung ứng khai báo; nội dung này không thay thế chứng nhận hoặc kiểm định độc lập.</p></section>
@endsection
