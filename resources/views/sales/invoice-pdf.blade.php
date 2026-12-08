<!doctype html>
<html lang="vi">
<head><meta charset="utf-8"><title>Hóa đơn {{ $order->invoice->invoice_number }}</title>
<style>
    body{font-family:DejaVu Sans,sans-serif;color:#24342b;font-size:12px;line-height:1.55}
    h1{font-size:22px;margin:0 0 4px}h2{font-size:14px;margin:22px 0 8px}
    .muted{color:#66766d}.header{border-bottom:2px solid #27734f;padding-bottom:14px}
    .details{width:100%;margin-top:15px}.details td{width:50%;vertical-align:top;padding:4px 0}
    table.items{width:100%;border-collapse:collapse;margin-top:8px}
    .items th,.items td{border:1px solid #dfe6df;padding:8px;text-align:left}
    .items th{background:#edf4ee}.number{text-align:right!important;white-space:nowrap}
    .total{text-align:right;font-size:15px;font-weight:bold;margin-top:14px}
    .qr{text-align:right;margin-top:15px}.qr svg{width:120px;height:120px}
    .footer{border-top:1px solid #dfe6df;margin-top:28px;padding-top:10px;font-size:10px}
</style></head>
<body>
<header class="header"><h1>NÔNG SẢN XANH</h1><div class="muted">Hóa đơn bán hàng · Chứng từ tham khảo của đồ án, không thay thế hóa đơn điện tử thuế</div></header>
<h2>HÓA ĐƠN {{ $order->invoice->invoice_number }}</h2>
<table class="details"><tr><td><strong>Mã đơn:</strong> {{ $order->order_number }}<br><strong>Ngày lập:</strong> {{ $order->invoice->issued_at->format('d/m/Y H:i') }}<br><strong>Trạng thái:</strong> {{ ['pending' => 'Chờ xác nhận', 'confirmed' => 'Đã xác nhận', 'completed' => 'Đã hoàn tất', 'cancelled' => 'Đã hủy'][$order->status] }}</td><td><strong>Người nhận:</strong> {{ $order->customer_name }}<br><strong>Điện thoại:</strong> {{ $order->customer_phone }}<br><strong>Địa chỉ:</strong> {{ $order->delivery_address }}</td></tr></table>
<h2>CHI TIẾT HÀNG HÓA</h2>
<table class="items"><thead><tr><th>#</th><th>Sản phẩm</th><th class="number">Số lượng</th><th class="number">Đơn giá</th><th class="number">Thành tiền</th></tr></thead><tbody>
@foreach ($order->items as $index => $item)<tr><td>{{ $index + 1 }}</td><td>{{ $item->product->name }}<br><span class="muted">Lô: {{ $item->allocations->pluck('batch.code')->filter()->implode(', ') ?: '—' }}</span></td><td class="number">{{ number_format((float) $item->quantity, 3) }} {{ $item->product->unit }}</td><td class="number">{{ number_format((float) $item->unit_price, 0, ',', '.') }} đ</td><td class="number">{{ number_format((float) $item->line_total, 0, ',', '.') }} đ</td></tr>@endforeach
</tbody></table><div class="total">Tổng thanh toán: {{ number_format((float) $order->total_amount, 0, ',', '.') }} đ</div>
<div class="qr">{!! $qrSvg !!}</div>
<div class="footer"><strong>Mã truy xuất:</strong> {{ $order->trace_code }}<br>Quét mã QR để mở trang truy xuất hóa đơn và nguồn gốc lô hàng. Thông tin liên hệ trên bản PDF này chỉ dành cho khách hàng sở hữu đơn và nhân viên/quản trị viên được cấp quyền.</div>
</body></html>
