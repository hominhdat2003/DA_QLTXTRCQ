<?php

namespace Database\Seeders;

use App\Models\Invoice;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Supplier;
use App\Models\User;
use App\Services\BatchEventIntegrityService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::updateOrCreate(
            ['email' => 'admin@nongsan.local'],
            ['name' => 'Quản trị viên', 'password' => Hash::make('Password123!'), 'role' => 'admin'],
        );
        User::updateOrCreate(
            ['email' => 'staff@nongsan.local'],
            ['name' => 'Nhân viên cửa hàng', 'password' => Hash::make('Password123!'), 'role' => 'staff'],
        );
        foreach (['Rau củ', 'Trái cây', 'Nông sản khô'] as $category) {
            ProductCategory::firstOrCreate(['name' => $category]);
        }

        $this->call(PublicSupplierSeeder::class);

        $supplier = Supplier::updateOrCreate(
            ['name' => 'Hợp tác xã Nông nghiệp Xanh'],
            [
                'phone' => '0900000001',
                'email' => 'lienhe@nongsan.local',
                'address' => 'Đà Lạt, Lâm Đồng',
                'notes' => 'Nhà cung cấp và thông tin liên hệ mô phỏng; không phải đối tác đã xác minh.',
                'record_type' => Supplier::TYPE_DEMO,
            ],
        );

        $product = Product::firstOrCreate(
            ['sku' => 'NSX-001'],
            ['name' => 'Cà chua bi', 'category' => 'Rau củ', 'unit' => 'kg', 'sale_price' => 65000, 'description' => 'Sản phẩm mẫu; tên gọi không xác nhận chứng nhận hữu cơ hoặc nguồn gốc thực tế.'],
        );
        if ($product->name === 'Cà chua bi hữu cơ' && $product->description === 'Sản phẩm mẫu đạt chứng nhận VietGAP.') {
            $product->update([
                'name' => 'Cà chua bi',
                'description' => 'Sản phẩm mẫu; tên gọi không xác nhận chứng nhận hữu cơ hoặc nguồn gốc thực tế.',
            ]);
        }
        if ((float) $product->sale_price <= 0) {
            $product->update(['sale_price' => 65000]);
        }

        $catalogProducts = [
            ['NSX-002', 'Hành tây', 'Rau củ', 'kg', 32000, 'Hành tây tươi, phù hợp chế biến nhiều món ăn hằng ngày.'],
            ['NSX-003', 'Khoai tây', 'Rau củ', 'kg', 35000, 'Khoai tây dùng để chiên, nấu canh hoặc chế biến món ăn gia đình.'],
            ['NSX-004', 'Cà rốt', 'Rau củ', 'kg', 28000, 'Cà rốt tươi, có thể dùng trong món xào, món hầm và salad.'],
            ['NSX-005', 'Dưa leo', 'Rau củ', 'kg', 25000, 'Dưa leo tươi dùng ăn trực tiếp hoặc chế biến món ăn.'],
            ['NSX-006', 'Bông cải xanh', 'Rau củ', 'kg', 45000, 'Bông cải xanh thích hợp cho các món hấp, luộc và xào.'],
            ['NSX-007', 'Xà lách', 'Rau củ', 'kg', 30000, 'Rau xà lách dùng ăn kèm hoặc làm salad.'],
            ['NSX-008', 'Khoai lang', 'Rau củ', 'kg', 29000, 'Khoai lang có thể luộc, hấp hoặc dùng trong các món ăn gia đình.'],
            ['NSX-009', 'Ớt chuông đỏ', 'Rau củ', 'kg', 58000, 'Ớt chuông đỏ dùng trong món xào, salad và món nướng.'],
            ['NSX-010', 'Tỏi', 'Rau củ', 'kg', 60000, 'Tỏi khô dùng làm gia vị trong chế biến món ăn.'],
            ['NSX-011', 'Chuối tiêu', 'Trái cây', 'kg', 28000, 'Chuối tiêu chín tự nhiên, phù hợp dùng làm trái cây tráng miệng.'],
            ['NSX-012', 'Cam sành', 'Trái cây', 'kg', 38000, 'Cam sành tươi, có thể dùng ăn trực tiếp hoặc pha nước.'],
            ['NSX-013', 'Xoài cát', 'Trái cây', 'kg', 55000, 'Xoài cát dùng ăn chín hoặc chế biến món tráng miệng.'],
            ['NSX-014', 'Táo đỏ', 'Trái cây', 'kg', 72000, 'Táo đỏ tươi dùng ăn trực tiếp hoặc kết hợp trong món tráng miệng.'],
        ];

        foreach ($catalogProducts as [$sku, $name, $category, $unit, $salePrice, $description]) {
            Product::firstOrCreate(
                ['sku' => $sku],
                [
                    'name' => $name,
                    'category' => $category,
                    'unit' => $unit,
                    'sale_price' => $salePrice,
                    'description' => $description.' Sản phẩm mẫu; cập nhật giá và thông tin theo hàng hóa thực tế trước khi kinh doanh.',
                    'is_active' => true,
                ],
            );
        }

        $this->call(DemoTraceabilitySeeder::class);
        $this->call(DemoPurchaseInvoiceSeeder::class);

        $batch = $product->batches()->first();
        if (! $batch) {
            $invoice = Invoice::firstOrCreate(
                ['code' => 'HD-MAU-001'],
                [
                    'trace_code' => Str::random(40),
                    'supplier_id' => $supplier->id,
                    'user_id' => $admin->id,
                    'issued_at' => now()->toDateString(),
                    'receiving_location' => 'Kho Nông Sản Xanh, Đà Lạt',
                    'status' => 'paid',
                    'total_amount' => 2250000,
                    'notes' => 'Dữ liệu minh họa phục vụ chạy thử đồ án.',
                ],
            );
            $item = $invoice->items()->firstOrCreate(
                ['product_id' => $product->id],
                ['quantity' => 50, 'unit_price' => 45000, 'line_total' => 2250000],
            );
            $batch = $item->batch()->firstOrCreate([], [
                'code' => 'LO-MAU-001',
                'trace_code' => Str::random(40),
                'product_id' => $product->id,
                'origin' => 'Đà Lạt, Lâm Đồng',
                'harvested_at' => now()->subDays(2)->toDateString(),
                'expires_at' => now()->addDays(8)->toDateString(),
                'certification' => 'VietGAP',
                'quantity' => 50,
                'remaining_quantity' => 50,
            ]);
        }

        if ($batch->events()->exists()) {
            $this->call(DemoCatalogInventorySeeder::class);
            return;
        }

        $events = app(BatchEventIntegrityService::class);
        $events->record($batch, $admin, [
            'event_type' => 'harvest',
            'event_at' => now()->subDays(2)->setTime(7, 0)->toDateTimeString(),
            'location' => 'Đà Lạt, Lâm Đồng',
            'details' => 'Dữ liệu minh họa do đơn vị cung cấp khai báo; cần đối chiếu chứng từ thực tế.',
            'reference_code' => 'LO-MAU-001',
        ]);
        $events->record($batch, $admin, [
            'event_type' => 'quality_check',
            'event_at' => now()->subDays(2)->setTime(9, 0)->toDateTimeString(),
            'location' => 'Đà Lạt, Lâm Đồng',
            'details' => 'Bản demo minh họa bước kiểm tra. Không phải kết quả kiểm định độc lập.',
            'reference_code' => 'VietGAP - dữ liệu minh họa',
        ]);
        $events->record($batch, $admin, [
            'event_type' => 'packaging',
            'event_at' => now()->subDay()->setTime(14, 0)->toDateTimeString(),
            'location' => 'Đà Lạt, Lâm Đồng',
            'details' => 'Thông tin đóng gói mẫu, được cửa hàng ghi nhận để minh họa hành trình.',
            'reference_code' => 'LO-MAU-001',
        ]);
        $events->record($batch, $admin, [
            'event_type' => 'receiving',
            'event_at' => now()->toDateTimeString(),
            'location' => 'Kho Nông Sản Xanh, Đà Lạt',
            'details' => 'Tiếp nhận lô hàng theo chứng từ mẫu của cửa hàng.',
            'reference_code' => 'HD-MAU-001',
        ]);
        $this->call(DemoCatalogInventorySeeder::class);
    }
}
