@extends('layouts.app')
@section('title', 'Chỉnh sửa hóa đơn')
@section('breadcrumb')
<a href="{{ route('hoa-don.index') }}">Hóa đơn nhập</a> <span>/</span><a href="{{ route('hoa-don.show', $invoice) }}">{{ $invoice->code }}</a> <span>/</span> Chỉnh sửa
@endsection
@section('content')
<div class="page-heading"><div><div class="eyebrow">CẬP NHẬT CÓ LƯU LỊCH SỬ</div><h1>Chỉnh sửa {{ $invoice->code }}</h1><p class="subtitle">Ngày nhập, nhà cung cấp, sản phẩm và thông tin nguồn gốc được giữ nguyên để bảo toàn dấu vết lô.</p></div><a class="button button-outline" href="{{ route('hoa-don.show', $invoice) }}">← Hủy</a></div>
<div class="print-note">Bạn có thể sửa số lượng, đơn giá, trạng thái thanh toán và ghi chú. Không thêm/xóa dòng hàng; thay đổi số lượng sẽ cập nhật tồn lô tương ứng. Mỗi lần thay đổi cần ghi lý do và lưu nhật ký.</div>
<form method="post" action="{{ route('hoa-don.update', $invoice) }}" class="invoice-form">@csrf @method('PUT')
<section class="panel form-panel"><div class="section-title"><h2>Thông tin hóa đơn</h2><p>{{ $invoice->supplier->name }} · Ngày nhập {{ $invoice->issued_at->format('d/m/Y') }} · {{ $invoice->receiving_location }}</p></div><div class="form-grid"><label class="field">Trạng thái thanh toán<select name="status"><option value="paid" @selected(old('status', $invoice->status) === 'paid')>Đã thanh toán</option><option value="pending" @selected(old('status', $invoice->status) === 'pending')>Chờ thanh toán</option></select>@error('status')<small class="field-error">{{ $message }}</small>@enderror</label><label class="field full">Ghi chú nội bộ<textarea name="notes" rows="2" maxlength="2000">{{ old('notes', $invoice->notes) }}</textarea>@error('notes')<small class="field-error">{{ $message }}</small>@enderror</label></div></section>
<section class="panel form-panel"><div class="section-title"><h2>Dòng hàng</h2><p>Sửa số lượng hoặc đơn giá cho các dòng hiện có; hệ thống tính lại thành tiền và tổng hóa đơn.</p></div>@error('items')<div class="field-error">{{ $message }}</div>@enderror
@foreach (old('items', $invoice->items->map(fn ($item) => ['id' => $item->id, 'quantity' => $item->quantity, 'unit_price' => $item->unit_price])->all()) as $index => $line)
@php($item = $invoice->items->firstWhere('id', (int) ($line['id'] ?? 0)))
@if ($item)
<div class="invoice-line"><input type="hidden" name="items[{{ $index }}][id]" value="{{ $item->id }}"><div class="form-grid"><div class="field"><strong>{{ $item->product->name }}</strong><small class="product-sku">{{ $item->product->sku }} · Lô {{ $item->batch?->code ?? 'chưa có' }}</small></div><label class="field">Số lượng nhập ({{ $item->product->unit }})<input name="items[{{ $index }}][quantity]" type="number" min="0.001" max="999999" step="0.001" value="{{ $line['quantity'] ?? $item->quantity }}" required>@error("items.$index.quantity")<small class="field-error">{{ $message }}</small>@enderror</label><label class="field">Đơn giá nhập<input name="items[{{ $index }}][unit_price]" type="number" min="0" max="9999999" step="0.01" value="{{ $line['unit_price'] ?? $item->unit_price }}" required>@error("items.$index.unit_price")<small class="field-error">{{ $message }}</small>@enderror</label><div class="field">Tồn lô hiện tại<strong>{{ number_format((float) ($item->batch?->remaining_quantity ?? 0), 3) }} {{ $item->product->unit }}</strong></div></div></div>
@endif
@endforeach
</section>
<section class="panel form-panel"><div class="section-title"><h2>Lý do chỉnh sửa <span class="required">*</span></h2><p>Thông tin này được lưu vào lịch sử hóa đơn và không thể sửa/xóa.</p></div><label class="field">Lý do<textarea name="reason" rows="3" minlength="5" maxlength="1000" required>{{ old('reason') }}</textarea>@error('reason')<small class="field-error">{{ $message }}</small>@enderror</label></section>
<div class="form-actions"><a class="button button-outline" href="{{ route('hoa-don.show', $invoice) }}">Hủy</a><button class="button button-primary">Lưu chỉnh sửa hóa đơn</button></div>
</form>
@endsection
