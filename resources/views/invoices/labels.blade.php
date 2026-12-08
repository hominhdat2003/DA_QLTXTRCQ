@extends('layouts.app')
@section('title', 'Tem truy xuất')
@section('breadcrumb')
<a href="{{ route('hoa-don.show', $invoice) }}">Hóa đơn {{ $invoice->code }}</a> <span>/</span> Tem QR
@endsection
@section('content')
<div class="page-heading no-print"><div><div class="eyebrow">IN NHÃN LÔ HÀNG</div><h1>Tem truy xuất theo hóa đơn</h1><p class="subtitle">{{ $invoice->code }} · {{ $invoice->supplier->name }} · {{ $invoice->issued_at->format('d/m/Y') }}</p></div><div class="button-row"><a class="button button-outline" href="{{ route('hoa-don.show', $invoice) }}">← Quay lại hóa đơn</a><button type="button" class="button button-primary" onclick="window.print()">In tem</button></div></div>
<div class="print-note no-print">Tem đầu tiên là QR hóa đơn, dẫn tới danh sách các lô liên quan; các tem tiếp theo là QR riêng từng lô, dùng dán lên bao bì tương ứng. Sau khi in, hãy dùng điện thoại quét thử từng mã trước khi phát hành.</div>
<section class="label-sheet">
    <article class="trace-label invoice-trace-label">
        <div class="label-copy"><span class="label-brand">NÔNG SẢN XANH · HỒ SƠ HÓA ĐƠN</span><h2>{{ $invoice->code }}</h2><p>{{ $invoice->supplier->name }} · Ngày nhập {{ $invoice->issued_at->format('d/m/Y') }}</p><span class="label-instruction">Quét mã để tra cứu các lô liên quan; thông tin tài chính và nội bộ không hiển thị công khai.</span></div>
        <div class="label-qr"><img src="{{ route('traceability.invoice-qr', $invoice->trace_code) }}?v={{ substr(sha1(config('traceability.public_url')), 0, 12) }}" alt="QR truy xuất hóa đơn {{ $invoice->code }}"><code>QR HÓA ĐƠN</code></div>
    </article>
    @forelse ($invoice->items as $item)
        @if ($item->batch)
            <article class="trace-label">
                <div class="label-copy"><span class="label-brand">NÔNG SẢN XANH · TRUY XUẤT LÔ</span><h2>{{ $item->product->name }}</h2><p>{{ $item->product->category }} · {{ $item->product->sku }}</p><dl><div><dt>Mã lô</dt><dd>{{ $item->batch->code }}</dd></div><div><dt>Vùng trồng</dt><dd>{{ $item->batch->origin }}</dd></div><div><dt>Thu hoạch</dt><dd>{{ $item->batch->harvested_at?->format('d/m/Y') ?? 'Chưa cập nhật' }}</dd></div><div><dt>Hạn sử dụng</dt><dd>{{ $item->batch->expires_at?->format('d/m/Y') ?? 'Chưa cập nhật' }}</dd></div></dl><span class="label-instruction">Quét mã để xem hành trình và thông tin nguồn gốc của lô.</span></div>
                <div class="label-qr"><img src="{{ route('traceability.qr', $item->batch->trace_code) }}?v={{ substr(sha1(config('traceability.public_url')), 0, 12) }}" alt="Mã QR truy xuất {{ $item->batch->code }}"><code>{{ substr($item->batch->trace_code, 0, 12) }}…</code></div>
            </article>
        @endif
    @empty
        <div class="panel empty">Hóa đơn chưa có lô nào để in nhãn.</div>
    @endforelse
</section>
@endsection
