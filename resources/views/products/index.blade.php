@extends('layouts.app')
@section('title', 'Sản phẩm')
@section('breadcrumb', 'Sản phẩm')
@section('content')
<div class="page-heading"><div><h1>Danh mục sản phẩm</h1><p class="subtitle">Quản lí mã SKU, ngành hàng và tồn kho theo lô nhập.</p></div><a class="button button-primary" href="{{ route('san-pham.create') }}">＋ Thêm sản phẩm</a></div>
<section class="panel">
    <form method="get" class="toolbar"><div class="toolbar-left"><div class="search"><input name="q" value="{{ request('q') }}" placeholder="Tìm tên, mã SKU, danh mục..." aria-label="Tìm sản phẩm"></div><select name="category" aria-label="Lọc danh mục"><option value="">Tất cả danh mục</option>@foreach ($categories as $category)<option value="{{ $category }}" @selected(request('category') === $category)>{{ $category }}</option>@endforeach</select></div><div class="toolbar-right"><button class="button button-outline">Lọc danh sách</button></div></form>
    <div class="table-wrap"><table><thead><tr><th>SẢN PHẨM</th><th>DANH MỤC</th><th>GIÁ BÁN</th><th>TỒN KHO</th><th>TRẠNG THÁI</th><th>MÃ TRUY XUẤT</th><th></th></tr></thead><tbody>
    @forelse ($products as $product)<tr><td><div class="product-cell"><span class="product-emoji">{{ $product->category === 'Trái cây' ? '🍎' : '🥬' }}</span><span><a class="product-name" href="{{ route('san-pham.show', $product) }}">{{ $product->name }}</a><small class="product-sku">{{ $product->sku }} · {{ $product->unit }}</small></span></div></td><td>{{ $product->category }}</td><td>{{ (float) $product->sale_price > 0 ? number_format((float) $product->sale_price, 0, ',', '.').' đ / '.$product->unit : 'Chưa mở bán' }}</td><td>{{ number_format((float) $product->stock_on_hand, 3) }} {{ $product->unit }}</td><td><span class="badge {{ $product->is_active ? 'badge-green' : 'badge-gray' }}">{{ $product->is_active ? 'Đang kinh doanh' : 'Ngừng kinh doanh' }}</span></td><td><a class="table-primary" href="{{ route('traceability.show', ['code' => $product->sku]) }}">Tra cứu SKU →</a></td><td class="actions"><a class="table-action" href="{{ route('san-pham.show', $product) }}">Tồn & hóa đơn</a><a class="table-action" href="{{ route('san-pham.edit', $product) }}">Chỉnh sửa</a>@if (auth()->user()->isAdmin())<form method="post" action="{{ route('san-pham.destroy', $product) }}" onsubmit="return confirm('Xóa sản phẩm này?')">@csrf @method('DELETE')<button class="table-action danger-text">Xóa</button></form>@endif</td></tr>
    @empty<tr><td colspan="7" class="empty">Chưa có sản phẩm phù hợp.</td></tr>@endforelse
    </tbody></table></div>
    <div class="pagination">{{ $products->links('pagination::simple-default') }}</div>
</section>
@endsection
