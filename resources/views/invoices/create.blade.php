@extends('layouts.app')
@section('title', 'Tạo hóa đơn')
@section('breadcrumb')<a href="{{ route('hoa-don.index') }}">Hóa đơn nhập</a> <span>/</span> Tạo mới@endsection
@section('content')
<div class="page-heading"><div><h1>Tạo hóa đơn nhập hàng</h1><p class="subtitle">Lưu hóa đơn sẽ đồng thời tạo thông tin tồn kho và mã truy xuất cho từng lô.</p></div></div>
@if ($suppliers->isEmpty() || $products->isEmpty())
    <div class="alert alert-error">Cần có ít nhất một nhà cung cấp vận hành và một sản phẩm đang kinh doanh trước khi tạo hóa đơn. Hồ sơ tham khảo công khai và dữ liệu mô phỏng không thể dùng làm nhà cung cấp cho lô hàng thực. <a href="{{ route('san-pham.create') }}">Thêm sản phẩm</a> · <a href="{{ route('nha-cung-cap.index') }}">Quản lí nhà cung cấp</a>.</div>
@else
<form method="post" action="{{ route('hoa-don.store') }}" class="invoice-form">@csrf
    <section class="panel form-panel">
        <div class="section-title"><h2>Thông tin chung</h2><p>Đơn vị cung cấp và trạng thái thanh toán</p></div>
        <div class="form-grid">
            <label class="field">Nhà cung cấp <span class="required">*</span><select name="supplier_id" required><option value="">Chọn nhà cung cấp</option>@foreach ($suppliers as $supplier)<option value="{{ $supplier->id }}" @selected(old('supplier_id') == $supplier->id)>{{ $supplier->name }}</option>@endforeach</select>@error('supplier_id')<small class="field-error">{{ $message }}</small>@enderror</label>
            <label class="field">Ngày nhập <span class="required">*</span><input type="date" name="issued_at" value="{{ old('issued_at', today()->toDateString()) }}" required>@error('issued_at')<small class="field-error">{{ $message }}</small>@enderror</label>
            <label class="field full">Địa điểm tiếp nhận <span class="required">*</span><input name="receiving_location" value="{{ old('receiving_location', 'Kho Nông Sản Xanh, Đà Lạt') }}" maxlength="180" required placeholder="Tên kho / cửa hàng nhận hàng">@error('receiving_location')<small class="field-error">{{ $message }}</small>@enderror</label>
            <label class="field">Trạng thái thanh toán<select name="status"><option value="paid" @selected(old('status', 'paid') === 'paid')>Đã thanh toán</option><option value="pending" @selected(old('status') === 'pending')>Chờ thanh toán</option></select></label>
            <label class="field full">Ghi chú<textarea name="notes" rows="2" maxlength="2000">{{ old('notes') }}</textarea>@error('notes')<small class="field-error">{{ $message }}</small>@enderror</label>
        </div>
    </section>
    <section class="panel form-panel invoice-lines-panel">
        <div class="section-title section-title-row"><div><h2>Chi tiết lô hàng</h2><p>Mỗi dòng tương ứng một lô có mã truy xuất riêng.</p></div><button type="button" class="button button-outline" data-add-line>＋ Thêm dòng</button></div>
        @error('items')<div class="field-error">{{ $message }}</div>@enderror
        <div class="invoice-lines" data-invoice-lines>
        @foreach (old('items', [['product_id' => '', 'quantity' => 1, 'unit_price' => '', 'origin' => '', 'harvested_at' => '', 'expires_at' => '', 'certification' => '']]) as $index => $line)
            <div class="invoice-line">
                <div class="form-grid">
                    <label class="field">Sản phẩm <span class="required">*</span><select name="items[{{ $index }}][product_id]" required><option value="">Chọn sản phẩm</option>@foreach ($products as $product)<option value="{{ $product->id }}" @selected(($line['product_id'] ?? '') == $product->id)>{{ $product->sku }} · {{ $product->name }}</option>@endforeach</select>@error("items.$index.product_id")<small class="field-error">{{ $message }}</small>@enderror</label>
                    <label class="field">Số lượng <span class="required">*</span><input name="items[{{ $index }}][quantity]" type="number" min="0.001" step="0.001" value="{{ $line['quantity'] ?? 1 }}" required>@error("items.$index.quantity")<small class="field-error">{{ $message }}</small>@enderror</label>
                    <label class="field">Đơn giá nhập (đ/đơn vị) <span class="required">*</span><input name="items[{{ $index }}][unit_price]" type="number" min="0" step="0.01" value="{{ $line['unit_price'] ?? '' }}" required>@error("items.$index.unit_price")<small class="field-error">{{ $message }}</small>@enderror</label>
                    <label class="field">Vùng trồng / nguồn gốc <span class="required">*</span><input name="items[{{ $index }}][origin]" value="{{ $line['origin'] ?? '' }}" maxlength="150" placeholder="Ví dụ: Đơn Dương, Lâm Đồng" required>@error("items.$index.origin")<small class="field-error">{{ $message }}</small>@enderror</label>
                    <label class="field">Ngày thu hoạch<input name="items[{{ $index }}][harvested_at]" type="date" value="{{ $line['harvested_at'] ?? '' }}">@error("items.$index.harvested_at")<small class="field-error">{{ $message }}</small>@enderror</label>
                    <label class="field">Hạn sử dụng<input name="items[{{ $index }}][expires_at]" type="date" value="{{ $line['expires_at'] ?? '' }}">@error("items.$index.expires_at")<small class="field-error">{{ $message }}</small>@enderror</label>
                    <label class="field full">Chứng nhận<input name="items[{{ $index }}][certification]" value="{{ $line['certification'] ?? '' }}" maxlength="100" placeholder="VietGAP, hữu cơ...">@error("items.$index.certification")<small class="field-error">{{ $message }}</small>@enderror</label>
                </div>
                <button type="button" class="remove-line" data-remove-line aria-label="Xóa dòng hàng">Xóa dòng</button>
            </div>
        @endforeach
        </div>
        <template id="invoice-line-template"><div class="invoice-line"><div class="form-grid">
            <label class="field">Sản phẩm <span class="required">*</span><select data-field="product_id" required><option value="">Chọn sản phẩm</option>@foreach ($products as $product)<option value="{{ $product->id }}">{{ $product->sku }} · {{ $product->name }}</option>@endforeach</select></label>
            <label class="field">Số lượng <span class="required">*</span><input data-field="quantity" type="number" min="0.001" step="0.001" value="1" required></label>
            <label class="field">Đơn giá nhập (đ/đơn vị) <span class="required">*</span><input data-field="unit_price" type="number" min="0" step="0.01" required></label>
            <label class="field">Vùng trồng / nguồn gốc <span class="required">*</span><input data-field="origin" maxlength="150" placeholder="Ví dụ: Đơn Dương, Lâm Đồng" required></label>
            <label class="field">Ngày thu hoạch<input data-field="harvested_at" type="date"></label>
            <label class="field">Hạn sử dụng<input data-field="expires_at" type="date"></label>
            <label class="field full">Chứng nhận<input data-field="certification" maxlength="100" placeholder="VietGAP, hữu cơ..."></label>
        </div><button type="button" class="remove-line" data-remove-line aria-label="Xóa dòng hàng">Xóa dòng</button></div></template>
        <div class="invoice-total-line">Tổng hóa đơn <strong data-invoice-total>0 đ</strong><small>Tổng được máy chủ tính lại khi lưu.</small></div>
    </section>
    <div class="form-actions"><a class="button button-outline" href="{{ route('hoa-don.index') }}">Hủy</a><button class="button button-primary">Lưu hóa đơn và tạo lô</button></div>
</form>
@endif
@endsection
