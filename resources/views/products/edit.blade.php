@extends('layouts.app')
@section('title', 'Chỉnh sửa sản phẩm')
@section('breadcrumb')<a href="{{ route('san-pham.index') }}">Sản phẩm</a> <span>/</span> Chỉnh sửa@endsection
@section('content')
<div class="page-heading"><div><h1>Cập nhật sản phẩm</h1><p class="subtitle">Tồn kho được tổng hợp từ số lượng còn lại trong các lô hàng.</p></div></div>
@include('products.form', ['product' => $product])
@endsection
