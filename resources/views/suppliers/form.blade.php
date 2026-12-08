@extends('layouts.app')
@section('title', $supplier->exists ? 'Chỉnh sửa nhà cung cấp' : 'Thêm nhà cung cấp')
@section('breadcrumb')<a href="{{ route('nha-cung-cap.index') }}">Nhà cung cấp</a> <span>/</span> {{ $supplier->exists ? 'Chỉnh sửa' : 'Thêm mới' }}@endsection
@section('content')
<div class="page-heading"><div><h1>{{ $supplier->exists ? 'Cập nhật nhà cung cấp' : 'Thêm nhà cung cấp' }}</h1><p class="subtitle">Thông tin liên hệ và vùng cung ứng nông sản.</p></div></div>
<section class="panel form-panel"><form method="post" action="{{ $supplier->exists ? route('nha-cung-cap.update', $supplier) : route('nha-cung-cap.store') }}">@csrf @if ($supplier->exists) @method('PUT') @endif
    <div class="form-grid">
        <label class="field full">Tên đơn vị <span class="required">*</span><input name="name" value="{{ old('name', $supplier->name) }}" required maxlength="150">@error('name')<small class="field-error">{{ $message }}</small>@enderror</label>
        <label class="field">Điện thoại<input name="phone" value="{{ old('phone', $supplier->phone) }}" maxlength="30">@error('phone')<small class="field-error">{{ $message }}</small>@enderror</label>
        <label class="field">Email<input type="email" name="email" value="{{ old('email', $supplier->email) }}" maxlength="150">@error('email')<small class="field-error">{{ $message }}</small>@enderror</label>
        <label class="field full">Địa chỉ / vùng trồng<input name="address" value="{{ old('address', $supplier->address) }}" maxlength="255">@error('address')<small class="field-error">{{ $message }}</small>@enderror</label>
        <label class="field full">Ghi chú / nhóm hàng / nguồn thông tin<textarea name="notes" rows="4" maxlength="2000" placeholder="Có thể ghi nhóm hàng, nguồn tham khảo và ngày kiểm tra thông tin">{{ old('notes', $supplier->notes) }}</textarea>@error('notes')<small class="field-error">{{ $message }}</small>@enderror</label>
    </div>
    <div class="form-actions"><a class="button button-outline" href="{{ route('nha-cung-cap.index') }}">Hủy</a><button class="button button-primary">Lưu nhà cung cấp</button></div>
</form></section>
@endsection
