@extends('layouts.app')
@section('title', 'Quản lí danh mục')
@section('breadcrumb', 'Quản lí danh mục')
@section('content')
<div class="page-heading"><div><h1>Quản lí danh mục</h1><p class="subtitle">Danh mục được dùng thống nhất trong quản trị sản phẩm và cửa hàng công khai.</p></div></div>
@if ($errors->any())<div class="alert alert-error" role="alert">{{ $errors->first() }}</div>@endif
<section class="panel"><div class="panel-heading"><div><h2>Thêm danh mục</h2><p>Đặt tên rõ ràng để khách dễ lọc và tìm sản phẩm.</p></div></div><form method="post" action="{{ route('danh-muc.store') }}" class="toolbar">@csrf<div class="toolbar-left"><input name="name" value="{{ old('name') }}" maxlength="80" placeholder="Tên danh mục" required><input name="description" value="{{ old('description') }}" maxlength="1000" placeholder="Mô tả (không bắt buộc)"></div><button class="button button-primary">Thêm danh mục</button></form>
<div class="table-wrap"><table><thead><tr><th>TÊN DANH MỤC</th><th>MÔ TẢ</th><th>SẢN PHẨM</th><th>THAO TÁC</th></tr></thead><tbody>
@forelse ($categories as $category)<tr><td><strong>{{ $category->name }}</strong></td><td>{{ $category->description ?: '—' }}</td><td>{{ $category->products_count }}</td><td><form method="post" action="{{ route('danh-muc.update', $category) }}" class="actions">@csrf @method('PUT')<input name="name" value="{{ $category->name }}" maxlength="80" required aria-label="Tên danh mục"><input name="description" value="{{ $category->description }}" maxlength="1000" placeholder="Mô tả" aria-label="Mô tả"><button class="table-action">Lưu</button></form>@if ($category->products_count === 0)<form method="post" action="{{ route('danh-muc.destroy', $category) }}" onsubmit="return confirm('Xóa danh mục này?')">@csrf @method('DELETE')<button class="table-action danger-text">Xóa</button></form>@endif</td></tr>
@empty<tr><td colspan="4" class="empty">Chưa có danh mục sản phẩm.</td></tr>@endforelse
</tbody></table></div><div class="pagination">{{ $categories->links('pagination::simple-default') }}</div></section>
@endsection
