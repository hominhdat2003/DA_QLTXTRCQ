@extends('layouts.public')
@section('title', 'Truy xuất nguồn gốc')
@section('content')
<section class="trace-hero public-hero"><span class="hero-leaf">🌱</span><h1>Biết rõ nguồn gốc.<br><span>An tâm lựa chọn.</span></h1><p>Quét QR lô hàng hoặc hóa đơn, hay tìm theo mã SKU, mã hóa đơn và tên sản phẩm để xem thông tin công khai.</p>
    <form method="get" action="{{ route('traceability.show') }}" class="trace-search public-search"><input name="q" value="{{ $query }}" aria-label="Mã QR, hóa đơn, SKU hoặc tên sản phẩm" placeholder="Nhập mã QR, mã hóa đơn, SKU hoặc tên sản phẩm" required><button class="button button-primary">Tra cứu nguồn gốc</button></form>
    <div class="sample-code">Mã mẫu: <a href="{{ route('traceability.show', ['code' => 'NSX-001']) }}">NSX-001</a> · <a href="{{ route('traceability.show', ['code' => 'HD-MAU-001']) }}">HD-MAU-001</a> · Tên mẫu: Cà chua bi</div>
</section>
@if ($query !== '')
    @if (! $product && $products->isEmpty() && ! $invoice)
        <section class="panel trace-message"><div class="empty"><strong>Không tìm thấy mã “{{ $query }}”.</strong><br>Quét mã QR trên tem lô hoặc kiểm tra lại mã tra cứu.</div></section>
    @else
        @if ($invoice)
            <section class="trace-result-heading"><div><span class="eyebrow">KẾT QUẢ TRUY XUẤT HÓA ĐƠN · THAM CHIẾU {{ $invoice->code }}</span><h2>Thông tin nguồn gốc theo chứng từ nhập</h2><p>{{ $invoice->supplier->name }} · Tiếp nhận ngày {{ $invoice->issued_at->format('d/m/Y') }} · Các lô hàng liên quan</p></div><span class="badge badge-green">Đã ghi nhận lô liên quan</span></section>
        @elseif ($product)
            <section class="trace-result-heading"><div><span class="eyebrow">KẾT QUẢ TRUY XUẤT SẢN PHẨM</span><h2>{{ $product->name }}</h2><p>{{ $product->sku }} · {{ $product->category }}</p></div><span class="badge {{ $product->is_active ? 'badge-green' : 'badge-gray' }}">{{ $product->is_active ? 'Đang kinh doanh' : 'Ngừng kinh doanh' }}</span></section>
        @elseif ($products->isNotEmpty())
            <section class="trace-result-heading"><div><span class="eyebrow">KẾT QUẢ TÌM THEO TÊN SẢN PHẨM</span><h2>{{ $products->count() }} sản phẩm phù hợp</h2><p>{{ $products->pluck('name')->join(' · ') }}</p></div></section>
        @endif
        @forelse ($batches as $resultBatch)
            @php($batchProduct = $resultBatch->product)
            @php($batchSupplier = $resultBatch->invoiceItem->invoice->supplier)
            @php($integrity = $integrityChecks->get($resultBatch->id))
            <section class="panel public-batch">
                <div class="panel-heading"><div><h2>{{ $batchProduct->name }}</h2><p>{{ $batchProduct->sku }} · Mã lô {{ $resultBatch->code }}</p></div><span class="badge {{ $resultBatch->events->isNotEmpty() && $integrity['valid'] ? 'badge-green' : 'badge-orange' }}">{{ $resultBatch->events->isEmpty() ? 'Chưa có nhật ký công khai' : ($integrity['valid'] ? 'Dữ liệu lô đã ghi nhận' : 'Cần đối chiếu dữ liệu') }}</span></div>
                @if (str_starts_with($resultBatch->code, 'DEMO-') || $resultBatch->invoiceItem->invoice->supplier->record_type === \App\Models\Supplier::TYPE_DEMO)
                    <div class="demo-trace-note"><strong>Lô dữ liệu mô phỏng</strong><span>Thông tin này chỉ để thử chức năng truy xuất, chưa xác minh và không đại diện cho nguồn gốc hoặc giao dịch thực tế.</span></div>
                @endif
                <div class="trace-facts"><div><span>Vùng trồng khai báo</span><strong>{{ $resultBatch->origin }}</strong></div><div><span>@if ($batchSupplier->record_type === \App\Models\Supplier::TYPE_PUBLIC_REFERENCE)Hồ sơ nhà cung cấp tham khảo · chưa xác nhận giao dịch @elseif ($batchSupplier->record_type === \App\Models\Supplier::TYPE_DEMO)Nhà cung cấp mô phỏng @else Đơn vị cung cấp @endif</span><strong>{{ $batchSupplier->name }}</strong></div><div><span>Ngày thu hoạch</span><strong>{{ $resultBatch->harvested_at?->format('d/m/Y') ?? 'Chưa được cập nhật' }}</strong></div><div><span>Hạn sử dụng</span><strong>{{ $resultBatch->expires_at?->format('d/m/Y') ?? 'Chưa được cập nhật' }}</strong></div><div><span>Chứng nhận do nhà cung cấp khai báo</span><strong>{{ $resultBatch->certification ?: 'Chưa cung cấp hồ sơ' }}</strong></div><div><span>Ngày tiếp nhận</span><strong>{{ $resultBatch->invoiceItem->invoice->issued_at->format('d/m/Y') }}</strong></div></div>
                <div class="public-invoice-link"><span>Chứng từ nhập liên quan</span><a href="{{ route('traceability.show', ['code' => $resultBatch->invoiceItem->invoice->trace_code]) }}">Hóa đơn {{ $resultBatch->invoiceItem->invoice->code }} · Xem thông tin công khai →</a></div>
                <div class="journey-heading"><div><h3>Hành trình lô hàng</h3><p>Mỗi mốc là một sự kiện có thời điểm và đơn vị ghi nhận.</p></div><span>{{ $resultBatch->events->count() }} mốc công khai</span></div>
                <div class="public-timeline">
                    @forelse ($resultBatch->events as $event)
                        <article class="trace-event"><span class="trace-event-icon">{{ ['harvest' => '🌱', 'quality_check' => '✓', 'packaging' => '▣', 'dispatch' => '↗', 'receiving' => '⌂'][$event->event_type] ?? '•' }}</span><div class="trace-event-content"><div class="trace-event-heading"><strong>{{ $event->stageLabel() }}</strong><time datetime="{{ $event->event_at->toIso8601String() }}">{{ $event->event_at->format('d/m/Y · H:i') }}</time></div><p>{{ $event->details }}</p><small>{{ $event->location ?: 'Địa điểm chưa được cập nhật' }} · Ghi nhận bởi đơn vị tham gia chuỗi cung ứng</small>@if ($event->reference_code)<span class="event-reference">Mã tham chiếu: {{ $event->reference_code }}</span>@endif</div></article>
                    @empty
                        <div class="empty">Chưa có sự kiện hành trình công khai. Thông tin nguồn gốc hiện do nhà cung cấp khai báo.</div>
                    @endforelse
                </div>
                @if ($resultBatch->events->isNotEmpty())
                    <div class="integrity-note {{ $integrity['valid'] ? 'integrity-ok' : 'integrity-warning' }}"><strong>{{ $integrity['valid'] ? 'Đối chiếu tính toàn vẹn nhật ký' : 'Không xác minh được toàn vẹn nhật ký' }}</strong><span>{{ $integrity['valid'] ? 'Chuỗi chữ ký liên tục trong dữ liệu của hệ thống.' : 'Một hoặc nhiều sự kiện không khớp dấu kiểm tra. Hãy liên hệ đơn vị quản lí lô.' }}</span>@if ($integrity['fingerprint'])<code>HMAC-SHA-256 · {{ $integrity['fingerprint'] }}</code>@endif</div>
                @endif
            </section>
        @empty
            <section class="panel trace-message"><div class="empty">Sản phẩm chưa có lô nhập được liên kết; chưa thể xác nhận hành trình.</div></section>
        @endforelse
    @endif
@endif
<section class="public-note"><strong>Phạm vi xác minh thông tin</strong><p>Thông tin vùng trồng, chứng nhận và sự kiện do nhà cung cấp hoặc cửa hàng nhập; dấu kiểm tra chỉ phát hiện thay đổi nhật ký trong ứng dụng, không thay thế kiểm định của bên độc lập. Trang công khai không hiển thị giá mua, tổng hóa đơn, trạng thái thanh toán, số lượng tồn kho hoặc ghi chú nội bộ.</p></section>
@endsection
