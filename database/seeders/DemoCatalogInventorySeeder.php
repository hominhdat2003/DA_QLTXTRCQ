<?php

namespace Database\Seeders;

use App\Models\Invoice;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DemoCatalogInventorySeeder extends Seeder
{
    private const PRODUCT_SKUS = [
        'NSX-001', 'NSX-002', 'NSX-003', 'NSX-004', 'NSX-005', 'NSX-006', 'NSX-007',
        'NSX-008', 'NSX-009', 'NSX-010', 'NSX-011', 'NSX-012', 'NSX-013', 'NSX-014',
    ];

    private const STOCK_QUANTITY = 50;

    public function run(): void
    {
        $admin = User::query()->where('email', 'admin@nongsan.local')->firstOrFail();
        $supplier = Supplier::query()->where('name', 'Nguồn dữ liệu demo - chưa xác minh')->firstOrFail();
        $invoice = Invoice::firstOrCreate(
            ['code' => 'HD-DEMO-TON-001'],
            [
                'trace_code' => Str::random(40),
                'supplier_id' => $supplier->id,
                'user_id' => $admin->id,
                'issued_at' => today()->toDateString(),
                'receiving_location' => 'Kho mô phỏng - không phải địa điểm thực tế',
                'status' => 'paid',
                'total_amount' => 0,
                'notes' => 'Hồ sơ kỹ thuật tạo tồn kho demo để thử đặt hàng; không phải giao dịch, chứng từ mua hàng hoặc hàng tồn thực tế.',
            ],
        );

        foreach (self::PRODUCT_SKUS as $sku) {
            $product = Product::query()
                ->where('sku', $sku)
                ->where('is_active', true)
                ->where('sale_price', '>', 0)
                ->first();

            if (! $product || $product->availableBatches()->exists()) {
                continue;
            }

            $item = $invoice->items()->firstOrCreate(
                ['product_id' => $product->id],
                [
                    'quantity' => self::STOCK_QUANTITY,
                    'unit_price' => 0,
                    'line_total' => 0,
                ],
            );

            $item->batch()->firstOrCreate([], [
                'code' => 'DEMO-STOCK-'.$sku,
                'trace_code' => Str::random(40),
                'product_id' => $product->id,
                'origin' => 'Dữ liệu demo - vùng trồng chưa xác minh',
                'quantity' => self::STOCK_QUANTITY,
                'remaining_quantity' => self::STOCK_QUANTITY,
            ]);
        }
    }
}