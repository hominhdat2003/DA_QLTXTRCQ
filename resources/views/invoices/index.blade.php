@extends('layouts.app')
@section('title', 'Hóa đơn nhập')
@section('breadcrumb', 'Hóa đơn nhập')
@section('content')
<div class="page-heading"><div><h1>Hóa đơn nhập hàng</h1><p class="subtitle">Mỗi dòng sản phẩm trên hóa đơn sinh ra một lô truy xuất độc lập.</p></div><a class="button button-primary" href="{{ route('hoa-don.create') }}">＋ Tạo hóa đơn</a></div>
<div class="demo-trace-note"><strong>Lưu ý về dữ liệu</strong><span>Hóa đơn có mã bắt đầu bằng HD-DEMO là hóa đơn minh họa, không phải giao dịch hay chứng từ mua hàng thật. Tên doanh nghiệp trong các hồ sơ tham khảo không xác nhận họ đã cung cấp hàng cho cửa hàng; các lô minh họa không được tính vào tồn khả dụng.</span></div>
<section class="panel">
    <form method="get" class="toolbar"><div class="toolbar-left"><div class="search"><input name="q" value="{{ request('q') }}" placeholder="Tìm mã hóa đơn, nhà cung cấp..." aria-label="Tìm hóa đơn"></div><select name="status" aria-label="Lọc trạng thái"><option value="">Tất cả trạng thái</option><option value="paid" @selected(request('status') === 'paid')>Đã thanh toán</option><option value="pending" @selected(request('status') === 'pending')>Chờ thanh toán</option></select></div><div class="toolbar-right"><button class="button button-outline">Lọc danh sách</button></div></form>
    <div class="table-wrap"><table><thead><tr><th>MÃ HÓA ĐƠN</th><th>NGÀY NHẬP</th><th>NHÀ CUNG CẤP</th><th>SỐ MẶT HÀNG</th><th>NGƯỜI LẬP</th><th>TỔNG TIỀN</th><th>TRẠNG THÁI</th><th>THAO TÁC</th></tr></thead><tbody>
    @forelse ($invoices as $invoice)<tr><td><a class="table-primary" href="{{ route('hoa-don.show', $invoice) }}">{{ $invoice->code }}</a>@if (str_starts_with($invoice->code, 'HD-DEMO-') || $invoice->supplier->record_type !== \App\Models\Supplier::TYPE_OPERATIONAL)<small class="product-sku">Hóa đơn minh họa · không phải giao dịch thật</small>@endif</td><td>{{ $invoice->issued_at->format('d/m/Y') }}</td><td>{{ $invoice->supplier->name }}</td><td>{{ $invoice->items_count }}</td><td>{{ $invoice->user->name }}</td><td><strong>{{ number_format((float) $invoice->total_amount, 0, ',', '.') }} đ</strong></td><td><span class="badge {{ $invoice->status === 'paid' ? 'badge-green' : 'badge-orange' }}">{{ $invoice->status === 'paid' ? 'Đã thanh toán' : 'Chờ thanh toán' }}</span></td><td><a class="table-action" href="{{ route('hoa-don.edit', $invoice) }}">Chỉnh sửa</a></td></tr>
    @empty<tr><td colspan="8" class="empty">Chưa có hóa đơn phù hợp.</td></tr>@endforelse
    </tbody></table></div><div class="pagination">{{ $invoices->links('pagination::simple-default') }}</div>
</section>
@endsection
