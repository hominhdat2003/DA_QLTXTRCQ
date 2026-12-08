@extends('layouts.public')
@section('title', 'Đơn hàng của tôi')
@section('content')
<section class="sales-page-heading"><span class="eyebrow">TÀI KHOẢN KHÁCH HÀNG</span><h1>Đơn hàng của tôi</h1><p>Theo dõi trạng thái, hóa đơn và thông tin truy xuất các đơn bạn đã đặt.</p></section>
<section class="panel"><div class="table-wrap"><table><thead><tr><th>MÃ ĐƠN</th><th>NGÀY ĐẶT</th><th>SẢN PHẨM</th><th>TỔNG TIỀN</th><th>TRẠNG THÁI</th><th></th></tr></thead><tbody>
@forelse ($orders as $order)<tr><td><strong>{{ $order->order_number }}</strong><small class="product-sku">{{ $order->invoice?->invoice_number }}</small></td><td>{{ $order->placed_at->format('d/m/Y H:i') }}</td><td>{{ $order->items_count }}</td><td>{{ number_format((float) $order->total_amount, 0, ',', '.') }} đ</td><td>{{ ['pending' => 'Chờ xác nhận', 'confirmed' => 'Đã xác nhận', 'completed' => 'Đã hoàn tất', 'cancelled' => 'Đã hủy'][$order->status] }}</td><td><a class="table-action" href="{{ route('customer.orders.show', $order) }}">Chi tiết</a></td></tr>
@empty<tr><td colspan="6" class="empty">Bạn chưa có đơn hàng nào. <a href="{{ route('catalog.index') }}">Khám phá sản phẩm →</a></td></tr>@endforelse
</tbody></table></div><div class="pagination">{{ $orders->links('pagination::simple-default') }}</div></section>
@endsection
