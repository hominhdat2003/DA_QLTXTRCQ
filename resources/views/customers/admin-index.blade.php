@extends('layouts.app')
@section('title', 'Khách hàng')
@section('breadcrumb', 'Khách hàng')
@section('content')
<div class="page-heading"><div><h1>Quản lí khách hàng</h1><p class="subtitle">Tài khoản đăng ký, lịch sử đặt hàng và trạng thái truy cập.</p></div></div>
<section class="panel"><form method="get" class="toolbar"><div class="toolbar-left"><div class="search"><input name="q" value="{{ request('q') }}" placeholder="Tên, email hoặc số điện thoại" aria-label="Tìm khách hàng"></div><select name="status"><option value="">Tất cả tài khoản</option><option value="active" @selected(request('status') === 'active')>Đang hoạt động</option><option value="inactive" @selected(request('status') === 'inactive')>Đã khóa</option></select></div><button class="button button-outline">Lọc</button></form>
<div class="table-wrap"><table><thead><tr><th>KHÁCH HÀNG</th><th>LIÊN HỆ</th><th>ĐỊA CHỈ</th><th>SỐ ĐƠN</th><th>TRẠNG THÁI</th><th></th></tr></thead><tbody>
@forelse ($customers as $customer)<tr><td><strong>{{ $customer->name }}</strong><small class="product-sku">{{ $customer->email }}</small></td><td>{{ $customer->phone ?: '—' }}</td><td>{{ $customer->delivery_address ?: '—' }}</td><td>{{ $customer->sales_orders_count }}</td><td><span class="badge {{ $customer->is_active ? 'badge-green' : 'badge-gray' }}">{{ $customer->is_active ? 'Hoạt động' : 'Đã khóa' }}</span></td><td><a class="table-action" href="{{ route('khach-hang-quan-tri.show', $customer) }}">Chi tiết</a></td></tr>
@empty<tr><td colspan="6" class="empty">Chưa có tài khoản khách hàng.</td></tr>@endforelse
</tbody></table></div><div class="pagination">{{ $customers->links('pagination::simple-default') }}</div></section>
@endsection
