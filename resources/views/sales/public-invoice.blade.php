@extends('layouts.public')
@section('title', 'Hóa đơn bán hàng '.$invoice->invoice_number)
@section('content')
<div class="sales-receipt">
    <div class="receipt-topline"><span class="eyebrow">HÓA ĐƠN BÁN HÀNG · BẢN TRA CỨU CÔNG KHAI</span><span class="badge {{ $order->status === 'completed' ? 'badge-green' : ($order->status === 'cancelled' ? 'badge-gray' : 'badge-orange') }}">{{ ['pending' => 'Chờ xác nhận', 'confirmed' => 'Đã xác nhận', 'completed' => 'Đã hoàn tất', 'cancelled' => 'Đã hủy'][$order->status] ?? 'Đang xử lí' }}</span></div>
    <h1>Đơn hàng {{ $order->order_number }}</h1>
    <p class="receipt-lead">Mã hóa đơn <strong>{{ $invoice->invoice_number }}</strong> · Lập lúc {{ $invoice->issued_at->format('d/m/Y H:i') }}</p>
    @if (auth()->check() && auth()->id() === $order->customer_id)
        <div class="receipt-actions"><a class="button button-primary" href="{{ route('customer.orders.pdf', $order) }}">Tải hóa đơn PDF</a></div>
    @endif
    @if (session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    <div class="receipt-customer"><span>Người mua</span><strong>{{ $maskedCustomerName }}</strong><small>Tên được ẩn một phần để bảo vệ riêng tư. Số điện thoại và địa chỉ nhận hàng không được công khai.</small></div>
    <section class="receipt-items"><h2>Sản phẩm trong đơn</h2>
        @foreach ($order->items as $item)
            <article class="receipt-item">
                <div class="receipt-item-heading"><strong>{{ $item->product->name }}</strong><span>{{ number_format((float) $item->quantity, 3) }} {{ $item->product->unit }} × {{ number_format((float) $item->unit_price, 0, ',', '.') }} đ</span></div>
                <div class="receipt-item-total">{{ number_format((float) $item->line_total, 0, ',', '.') }} đ</div>
                <div class="receipt-batches"><strong>Nguồn gốc các lô được phân bổ</strong>
                    @foreach ($item->allocations as $allocation)
                        @php($batch = $allocation->batch)
                        @php($integrity = $integrityChecks->get($batch->id))
                        <div class="receipt-batch"><span>{{ $batch->origin ?: 'Chưa cập nhật vùng trồng' }} · Lô {{ $batch->code }} · {{ number_format((float) $allocation->quantity, 3) }} {{ $item->product->unit }}</span><a href="{{ route('traceability.show', ['code' => $batch->trace_code]) }}">Hành trình và chứng từ nguồn hàng →</a>
                            @if ($batch->events->isNotEmpty())
                                <div class="receipt-batch-timeline"><strong>{{ $integrity['valid'] ? 'Nhật ký lô đã ghi nhận' : 'Cần đối chiếu tính toàn vẹn nhật ký' }}</strong>@foreach ($batch->events as $event)<div><span>{{ $event->stageLabel() }} · {{ $event->event_at->format('d/m/Y H:i') }}</span><small>{{ $event->details }}</small></div>@endforeach</div>
                            @else
                                <small>Chưa có sự kiện hành trình công khai cho lô này.</small>
                            @endif
                        </div>
                    @endforeach
                </div>
            </article>
        @endforeach
    </section>
    <div class="receipt-grand-total"><span>Tổng tiền hàng</span><strong>{{ number_format((float) $invoice->total_amount, 0, ',', '.') }} đ</strong></div>
    <section class="receipt-qr"><div><h2>QR tra cứu hóa đơn</h2><p>Lưu liên kết hoặc quét mã để mở lại bản tra cứu công khai của đơn hàng.</p></div><img src="{{ route('sales.invoice-qr', $invoice->trace_code) }}" alt="QR truy xuất hóa đơn {{ $invoice->invoice_number }}"></section>
    <p class="receipt-disclaimer">Đây là hóa đơn bán hàng nội bộ do prototype tạo để minh họa luồng đặt hàng và truy xuất. Không phải hóa đơn điện tử có mã của cơ quan thuế; trạng thái đơn không xác nhận giao dịch thanh toán.</p>
</div>
@endsection
