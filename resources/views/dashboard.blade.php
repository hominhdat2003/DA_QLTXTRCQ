@extends('layouts.app')
@section('title', 'Tổng quan')
@section('breadcrumb', 'Tổng quan')
@section('content')
<div class="page-heading dashboard-welcome"><div class="dashboard-welcome-copy"><span class="eyebrow">BẢNG ĐIỀU KHIỂN · NÔNG SẢN XANH</span><h1>Chào buổi sáng, {{ auth()->user()->name }} <span aria-hidden="true">👋</span></h1><p class="subtitle">Theo dõi hoạt động kinh doanh và truy xuất lô hàng của bạn.</p></div><div class="button-row"><a class="button button-outline" href="{{ route('hoa-don.index') }}">Xem hóa đơn</a><a class="button button-primary" href="{{ route('hoa-don.create') }}"><span aria-hidden="true">＋</span> Tạo hóa đơn nhập</a></div></div>
<section class="stats">
    <article class="stat-card"><div class="stat-top"><span>Sản phẩm kinh doanh</span><span class="stat-icon">🥬</span></div><strong class="stat-number">{{ number_format($productCount) }}</strong><div class="stat-foot"><a href="{{ route('san-pham.index') }}">Quản lí danh mục →</a></div></article>
    <article class="stat-card"><div class="stat-top"><span>Hóa đơn tháng này</span><span class="stat-icon">🧾</span></div><strong class="stat-number">{{ number_format($invoiceCount) }}</strong><div class="stat-foot"><a href="{{ route('hoa-don.index') }}">Xem giao dịch →</a></div></article>
    <article class="stat-card"><div class="stat-top"><span>Giá trị tồn kho</span><span class="stat-icon">💰</span></div><strong class="stat-number stat-money">{{ number_format((float) $inventoryValue, 0, ',', '.') }} đ</strong><div class="stat-foot">Ước tính theo giá nhập gần nhất</div></article>
    <article class="stat-card"><div class="stat-top"><span>Nhà cung cấp</span><span class="stat-icon">♧</span></div><strong class="stat-number">{{ number_format($supplierCount) }}</strong><div class="stat-foot"><a href="{{ route('nha-cung-cap.index') }}">Danh bạ đối tác →</a></div></article>
</section>
<div class="dashboard-grid">
    <section class="panel"><div class="panel-heading"><div><h2>Hóa đơn nhập gần đây</h2><p>Giao dịch và lô hàng được ghi nhận gần nhất</p></div><a class="text-link" href="{{ route('hoa-don.index') }}">Xem tất cả →</a></div>
        <div class="table-wrap"><table><thead><tr><th>MÃ HÓA ĐƠN</th><th>NHÀ CUNG CẤP</th><th>NGÀY NHẬP</th><th>TỔNG TIỀN</th></tr></thead><tbody>
        @forelse ($recentInvoices as $invoice)<tr><td><a class="table-primary" href="{{ route('hoa-don.show', $invoice) }}">{{ $invoice->code }}</a></td><td>{{ $invoice->supplier->name }}</td><td>{{ $invoice->issued_at->format('d/m/Y') }}</td><td>{{ number_format((float) $invoice->total_amount, 0, ',', '.') }} đ</td></tr>
        @empty<tr><td colspan="4" class="empty">Chưa có hóa đơn nhập. <a href="{{ route('hoa-don.create') }}">Tạo hóa đơn đầu tiên →</a></td></tr>@endforelse
        </tbody></table></div>
    </section>
    <section class="panel"><div class="panel-heading"><div><h2>Lô hàng sắp hết hạn</h2><p>Cần ưu tiên kiểm tra trong 7 ngày tới</p></div><span class="badge badge-orange">{{ $expiringBatches->count() }} lô</span></div>
        <div class="invoice-list">
        @forelse ($expiringBatches as $batch)<div class="invoice-row"><div><a class="invoice-code table-primary" href="{{ route('traceability.show', ['code' => $batch->code]) }}">{{ $batch->code }}</a><div class="invoice-meta">{{ $batch->product->name }} · {{ $batch->remaining_quantity }} {{ $batch->product->unit }}</div></div><div class="invoice-total">{{ $batch->expires_at->format('d/m/Y') }}<small>Hạn sử dụng</small></div></div>
        @empty<div class="empty">Không có lô hàng sắp hết hạn.</div>@endforelse
        </div>
    </section>
</div>
<section class="trace-banner"><div class="trace-copy"><span class="trace-icon">🔎</span><div><strong>Tra cứu nguồn gốc sản phẩm</strong><p>Tra theo QR, mã lô, SKU, hóa đơn hoặc tên sản phẩm.</p></div></div><form class="trace-form" method="get" action="{{ route('traceability.show') }}"><input name="q" required placeholder="QR, NSX-001, tên sản phẩm hoặc hóa đơn" aria-label="Mã QR, tên sản phẩm hoặc mã hóa đơn"><button class="button button-primary">Tra cứu</button></form></section>
@endsection
