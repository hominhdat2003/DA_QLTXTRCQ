@extends('layouts.app')
@section('title', 'Thêm sản phẩm')
@section('breadcrumb')<a href="{{ route('san-pham.index') }}">Sản phẩm</a> <span>/</span> Thêm mới@endsection
@section('content')
<div class="page-heading"><div><h1>Thêm sản phẩm mới</h1><p class="subtitle">Tồn kho được tổng hợp từ số lượng còn lại trong các lô hàng.</p></div></div>
@include('products.form', ['product' => $product])
@endsection
