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

class DemoPurchaseInvoiceSeeder extends Seeder
{
    private const INVOICES = [
        [
            'code' => 'HD-DEMO-NHAP-001',
            'supplier' => 'Công ty TNHH Đà Lạt GAP',
            'days_ago' => 6,
            'lines' => [
                ['NSX-002', 15, 18000],
                ['NSX-003', 20, 21000],
                ['NSX-004', 12, 16000],
            ],
        ],
        [
            'code' => 'HD-DEMO-NHAP-002',
            'supplier' => 'Vina T&T Group',
            'days_ago' => 3,
            'lines' => [
                ['NSX-011', 25, 17000],
                ['NSX-012', 16, 24000],
                ['NSX-013', 10, 36000],
            ],
        ],
        [
            'code' => 'HD-DEMO-NHAP-003',
            'supplier' => 'The Fruit Republic',
            'days_ago' => 1,
            'lines' => [
                ['NSX-011', 25, 17000],
                ['NSX-012', 16, 24000],
                ['NSX-013', 10, 36000],
            ],
        ],
        [
            'code' => 'HD-DEMO-NHAP-004',
            'supplier' => 'Nafoods Group',
            'days_ago' => 2,
            'lines' => [
                ['NSX-012', 12, 22000],
                ['NSX-013', 14, 33000],
                ['NSX-014', 8, 47000],
            ],
        ],
        [
            'code' => 'HD-DEMO-NHAP-005',
            'supplier' => 'Organica',
            'days_ago' => 4,
            'lines' => [
                ['NSX-005', 18, 14000],
                ['NSX-006', 8, 32000],
                ['NSX-007', 10, 19000],
            ],
        ],
    ];

    public function run(): void
    {
        $admin = User::query()->where('email', 'admin@nongsan.local')->firstOrFail();

        DB::transaction(function () use ($admin): void {
            foreach (self::INVOICES as $invoiceData) {
                $supplier = Supplier::query()
                    ->where('name', $invoiceData['supplier'])
                    ->where('record_type', Supplier::TYPE_PUBLIC_REFERENCE)
                    ->firstOrFail();
                $issuedAt = today()->subDays($invoiceData['days_ago'])->toDateString();
                $total = collect($invoiceData['lines'])
                    ->sum(fn (array $line): float => $line[1] * $line[2]);
                $existingInvoice = Invoice::query()
                    ->where('code', $invoiceData['code'])
                    ->first();

                $invoice = Invoice::updateOrCreate(
                    ['code' => $invoiceData['code']],
                    [
                        'trace_code' => $existingInvoice?->trace_code ?: Str::random(40),
                        'supplier_id' => $supplier->id,
                        'user_id' => $admin->id,
                        'issued_at' => $issuedAt,
                        'receiving_location' => 'Kho tiếp nhận - dữ liệu minh họa',
                        'status' => 'pending',
                        'total_amount' => $total,
                        'notes' => 'HÓA ĐƠN MINH HỌA, KHÔNG PHẢI GIAO DỊCH THẬT. Tên nhà cung cấp chỉ lấy từ hồ sơ tham khảo công khai; không xác nhận có quan hệ cung ứng hoặc giao dịch với cửa hàng. Ngày, số lượng, đơn giá và trạng thái chỉ phục vụ trình diễn.',
                    ],
                );

                $existingItems = $invoice->items()->with('batch')->orderBy('id')->get();

                foreach ($invoiceData['lines'] as $index => [$sku, $quantity, $unitPrice]) {
                    $product = Product::query()->where('sku', $sku)->firstOrFail();
                    $lineTotal = $quantity * $unitPrice;
                    $item = $existingItems->get($index);

                    if ($item) {
                        $item->update([
                            'product_id' => $product->id,
                            'quantity' => $quantity,
                            'unit_price' => $unitPrice,
                            'line_total' => $lineTotal,
                        ]);
                    } else {
                        $item = InvoiceItem::create([
                            'invoice_id' => $invoice->id,
                            'product_id' => $product->id,
                            'quantity' => $quantity,
                            'unit_price' => $unitPrice,
                            'line_total' => $lineTotal,
                        ]);
                    }

                    $batchData = [
                        'code' => 'DEMO-IN-'.substr($invoiceData['code'], -3).'-'.$sku,
                        'trace_code' => Str::random(40),
                        'product_id' => $product->id,
                        'origin' => 'Dữ liệu mô phỏng - nguồn gốc chưa xác minh',
                        'quantity' => $quantity,
                        'remaining_quantity' => 0,
                    ];

                    if ($item->batch) {
                        unset($batchData['trace_code']);
                        $item->batch->update($batchData);
                    } else {
                        $item->batch()->create($batchData);
                    }
                }
            }
        });
    }
}
