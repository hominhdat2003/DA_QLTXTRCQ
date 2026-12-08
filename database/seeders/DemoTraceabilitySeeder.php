<?php

namespace Database\Seeders;

use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DemoTraceabilitySeeder extends Seeder
{
    private const PRODUCT_SKUS = [
        'NSX-002',
        'NSX-003',
        'NSX-004',
        'NSX-005',
        'NSX-006',
        'NSX-007',
        'NSX-008',
        'NSX-009',
        'NSX-010',
        'NSX-011',
        'NSX-012',
        'NSX-013',
        'NSX-014',
    ];

    public function run(): void
    {
        $admin = User::query()->where('email', 'admin@nongsan.local')->firstOrFail();
        Product::query()
            ->where('sku', 'NSX-001')
            ->where('name', 'Cà chua bi hữu cơ')
            ->where('description', 'Sản phẩm mẫu đạt chứng nhận VietGAP.')
            ->update([
                'name' => 'Cà chua bi',
                'description' => 'Sản phẩm mẫu; tên gọi không xác nhận chứng nhận hữu cơ hoặc nguồn gốc thực tế.',
            ]);

        Supplier::query()
            ->where('name', 'Hợp tác xã Nông nghiệp Xanh')
            ->update(['record_type' => Supplier::TYPE_DEMO]);

        $supplier = Supplier::updateOrCreate(
            ['name' => 'Nguồn dữ liệu demo - chưa xác minh'],
            [
                'address' => 'Không áp dụng - dữ liệu mô phỏng',
                'notes' => 'Hồ sơ kỹ thuật để trình diễn chức năng truy xuất; không phải nhà cung cấp thực tế và không xác nhận quan hệ cung ứng.',
                'record_type' => Supplier::TYPE_DEMO,
            ],
        );
        $invoice = Invoice::firstOrCreate(
            ['code' => 'HD-DEMO-TRUY-XUAT-001'],
            [
                'trace_code' => Str::random(40),
                'supplier_id' => $supplier->id,
                'user_id' => $admin->id,
                'issued_at' => today()->toDateString(),
                'receiving_location' => 'Điểm tiếp nhận mô phỏng - chưa xác minh',
                'status' => 'paid',
                'total_amount' => 0,
                'notes' => 'Chứng từ mô phỏng cho các lô demo. Không phải giao dịch hoặc chứng từ mua hàng thực tế.',
            ],
        );

        DB::transaction(function () use ($invoice): void {
            foreach (self::PRODUCT_SKUS as $sku) {
                $product = Product::query()->where('sku', $sku)->first();

                if (! $product || $product->batches()->exists()) {
                    continue;
                }

                $item = InvoiceItem::firstOrCreate(
                    ['invoice_id' => $invoice->id, 'product_id' => $product->id],
                    ['quantity' => 0.001, 'unit_price' => 0, 'line_total' => 0],
                );

                $item->batch()->firstOrCreate([], [
                    'code' => 'DEMO-'.$sku,
                    'trace_code' => Str::random(40),
                    'product_id' => $product->id,
                    'origin' => 'Dữ liệu demo - vùng trồng chưa xác minh',
                    'quantity' => 0.001,
                    'remaining_quantity' => 0,
                ]);
            }
        });
    }
}
