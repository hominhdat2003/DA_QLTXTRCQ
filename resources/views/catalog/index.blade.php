@extends('layouts.public')
@section('title', 'Danh mục nông sản')
@section('content')
<section class="catalog-hero">
    <span class="eyebrow">NÔNG SẢN XANH · DANH MỤC CÔNG KHAI</span>
    <h1>Nông sản rõ nguồn gốc,<br><span>an tâm lựa chọn.</span></h1>
    <p>Chọn nông sản, đặt hàng trực tuyến và xem thông tin truy xuất của các lô hàng đã được ghi nhận.</p>
    <form method="get" action="{{ route('catalog.index') }}" class="catalog-search">
        <label class="sr-only" for="catalog-q">Tìm sản phẩm</label>
        <input id="catalog-q" name="q" value="{{ $query }}" placeholder="Tìm theo tên, mã SKU hoặc nhóm sản phẩm">
        <label class="sr-only" for="catalog-category">Nhóm sản phẩm</label>
        <select id="catalog-category" name="category">
            <option value="">Tất cả nhóm hàng</option>
            @foreach ($categories as $option)
                <option value="{{ $option }}" @selected($category === $option)>{{ $option }}</option>
            @endforeach
        </select>
        <button class="button button-primary">Tìm sản phẩm</button>
    </form>
</section>

<section class="catalog-section" aria-labelledby="catalog-heading">
    <div class="catalog-section-heading">
        <div><span class="eyebrow">SẢN PHẨM ĐANG KINH DOANH</span><h2 id="catalog-heading">Danh mục sản phẩm</h2></div>
        <span>{{ $products->total() }} sản phẩm</span>
    </div>
    @if ($products->isNotEmpty())
        <div class="catalog-grid">
            @foreach ($products as $product)
                <article class="catalog-card">
                    <a class="catalog-card-visual" href="{{ route('catalog.show', $product->sku) }}" aria-label="Xem {{ $product->name }}">
                        <x-product-illustration :product="$product" />
                        <span class="catalog-category">{{ $product->category }}</span>
                    </a>
                    <div class="catalog-card-body">
                        <span class="catalog-sku">{{ $product->sku }}</span>
                        <h3><a href="{{ route('catalog.show', $product->sku) }}">{{ $product->name }}</a></h3>
                        <p>{{ \Illuminate\Support\Str::limit($product->description ?: 'Thông tin sản phẩm và các lô truy xuất được ghi nhận trong hệ thống.', 120) }}</p>
                        <div class="catalog-card-footer"><span>{{ (float) $product->sale_price > 0 ? number_format((float) $product->sale_price, 0, ',', '.').' đ / '.$product->unit : 'Liên hệ cửa hàng' }}<small class="catalog-availability">{{ (float) $product->sale_price <= 0 ? 'Chưa mở bán' : ((float) $product->available_quantity > 0 ? 'Có thể đặt hàng' : 'Tạm hết hàng') }}</small></span><a href="{{ route('catalog.show', $product->sku) }}">Xem chi tiết <span aria-hidden="true">→</span></a></div>
                    </div>
                </article>
            @endforeach
        </div>
        <div class="pagination">{{ $products->links() }}</div>
    @else
        <div class="catalog-empty"><span aria-hidden="true">⌕</span><strong>Chưa tìm thấy sản phẩm phù hợp</strong><p>Thử từ khóa khác hoặc chọn “Tất cả nhóm hàng”.</p><a class="button button-outline" href="{{ route('catalog.index') }}">Xem toàn bộ sản phẩm</a></div>
    @endif
</section>
<section class="catalog-disclaimer"><strong>Thông tin minh bạch</strong><p>Giá bán và trạng thái còn hàng được hiển thị để khách tham khảo; số lượng tồn chính xác, giá mua và thông tin quản trị không công khai. Thông tin nguồn gốc do đơn vị cung cấp hoặc cửa hàng khai báo.</p></section>
@endsection
