@extends('layouts.app')
@section('title', 'Đơn bán hàng')
@section('breadcrumb', 'Đơn bán hàng')
@section('content')
<div class="page-heading"><div><h1>Đơn bán hàng</h1><p class="subtitle">Đơn khách đặt từ danh mục công khai; tồn được phân bổ theo lô và có thể truy xuất bằng QR.</p></div><a class="button button-outline" href="{{ route('catalog.index') }}" target="_blank" rel="noopener">Mở cửa hàng công khai</a></div>
<section class="panel">
    <form method="get" class="toolbar"><div class="toolbar-left"><div class="search"><input name="q" value="{{ request('q') }}" placeholder="Mã đơn, hóa đơn, tên khách..." aria-label="Tìm đơn bán"></div><select name="status" aria-label="Lọc trạng thái"><option value="">Tất cả trạng thái</option>@foreach (['pending' => 'Chờ xác nhận', 'confirmed' => 'Đã xác nhận', 'completed' => 'Đã hoàn tất', 'cancelled' => 'Đã hủy'] as $value => $label)<option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>@endforeach</select></div><button class="button button-outline">Lọc đơn</button></form>
    <div class="table-wrap"><table><thead><tr><th>MÃ ĐƠN</th><th>THỜI GIAN</th><th>KHÁCH HÀNG</th><th>SẢN PHẨM</th><th>TỔNG TIỀN</th><th>TRẠNG THÁI</th><th></th></tr></thead><tbody>
    @forelse ($orders as $order)<tr><td><strong>{{ $order->order_number }}</strong><small class="product-sku">{{ $order->invoice?->invoice_number }}</small></td><td>{{ $order->placed_at->format('d/m/Y H:i') }}</td><td>{{ $order->customer_name }}<small class="product-sku">{{ $order->customer_phone }}</small></td><td>{{ $order->items_count }}</td><td>{{ number_format((float) $order->total_amount, 0, ',', '.') }} đ</td><td><span class="badge {{ $order->status === 'completed' ? 'badge-green' : ($order->status === 'cancelled' ? 'badge-gray' : 'badge-orange') }}">{{ ['pending' => 'Chờ xác nhận', 'confirmed' => 'Đã xác nhận', 'completed' => 'Đã hoàn tất', 'cancelled' => 'Đã hủy'][$order->status] }}</span></td><td><a class="table-action" href="{{ route('don-hang-quan-tri.show', $order) }}">Chi tiết</a></td></tr>
    @empty<tr><td colspan="7" class="empty">Chưa có đơn bán nào.</td></tr>@endforelse
    </tbody></table></div><div class="pagination">{{ $orders->links('pagination::simple-default') }}</div>
</section>
@endsection
