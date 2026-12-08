@extends('layouts.app')
@section('title', 'Nhà cung cấp')
@section('breadcrumb', 'Nhà cung cấp')
@section('content')
<div class="page-heading"><div><h1>Nhà cung cấp</h1><p class="subtitle">Hồ sơ nhà cung cấp vận hành được tách biệt với thông tin tham khảo công khai và dữ liệu mô phỏng. Chỉ hồ sơ vận hành được chọn khi tạo hóa đơn nhập.</p></div>@if (auth()->user()->isAdmin())<a class="button button-primary" href="{{ route('nha-cung-cap.create') }}">＋ Thêm nhà cung cấp</a>@endif</div>
<section class="panel"><div class="table-wrap"><table><thead><tr><th>TÊN ĐƠN VỊ</th><th>ĐIỆN THOẠI</th><th>EMAIL</th><th>ĐỊA CHỈ</th><th>SỐ HÓA ĐƠN</th><th></th></tr></thead><tbody>
@forelse ($suppliers as $supplier)<tr><td><strong>{{ $supplier->name }}</strong><small class="product-sku">@if ($supplier->record_type === \App\Models\Supplier::TYPE_PUBLIC_REFERENCE)Hồ sơ tham khảo công khai · chưa xác nhận quan hệ cung ứng @elseif ($supplier->record_type === \App\Models\Supplier::TYPE_DEMO)Dữ liệu mô phỏng · không phải đối tác xác minh @else Nhà cung cấp vận hành @endif</small>@if ($supplier->notes)<small class="product-sku">{{ \Illuminate\Support\Str::limit($supplier->notes, 190) }}</small>@endif @if ($supplier->source_url)<small class="product-sku"><a href="{{ $supplier->source_url }}" target="_blank" rel="noopener noreferrer">Mở nguồn công khai ↗</a></small>@endif</td><td>{{ $supplier->phone ?: '—' }}</td><td>{{ $supplier->email ?: '—' }}</td><td>{{ $supplier->address ?: '—' }}</td><td>{{ $supplier->invoices_count }}</td><td>@if (auth()->user()->isAdmin())<a class="table-action" href="{{ route('nha-cung-cap.edit', $supplier) }}">Chỉnh sửa</a>@endif</td></tr>
@empty<tr><td colspan="6" class="empty">Chưa có nhà cung cấp.</td></tr>@endforelse
</tbody></table></div><div class="pagination">{{ $suppliers->links('pagination::simple-default') }}</div></section>
@endsection
