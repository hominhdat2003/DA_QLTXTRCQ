<?php

namespace Tests\Feature;

use App\Models\Batch;
use App\Models\Invoice;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\User;
use App\Services\BatchEventIntegrityService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class InvoiceTraceabilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_creating_an_invoice_atomically_records_invoice_item_and_traceable_batch(): void
    {
        $initialOutputBufferLevel = ob_get_level();
        $user = User::factory()->admin()->create();
        $supplier = Supplier::create(['name' => 'Hợp tác xã Đà Lạt']);
        $product = Product::create([
            'sku' => 'NSX-TEST-01',
            'name' => 'Cà chua bi',
            'category' => 'Rau củ',
            'unit' => 'kg',
            'is_active' => true,
        ]);

        $response = $this->actingAs($user)->post(route('hoa-don.store'), [
            'supplier_id' => $supplier->id,
            'issued_at' => '2026-10-30',
            'receiving_location' => 'Kho Đà Lạt',
            'status' => 'paid',
            'items' => [[
                'product_id' => $product->id,
                'quantity' => 12.5,
                'unit_price' => 40000,
                'origin' => 'Đơn Dương, Lâm Đồng',
                'harvested_at' => '2026-10-28',
                'expires_at' => '2026-11-05',
                'certification' => 'VietGAP',
            ]],
        ]);

        $response->assertRedirect();
        $this->assertDatabaseCount('invoices', 1);
        $this->assertDatabaseCount('invoice_items', 1);
        $this->assertDatabaseCount('batches', 1);
        $this->assertDatabaseCount('batch_events', 2);
        $this->assertSame(500000.0, (float) Invoice::firstOrFail()->total_amount);
        $this->assertSame(12.5, (float) $product->fresh()->stock);

        $invoice = Invoice::firstOrFail();
        $this->assertNotEmpty($invoice->trace_code);
        $batch = Batch::firstOrFail();
        $this->assertNotEmpty($batch->trace_code);
        $this->assertTrue(app(BatchEventIntegrityService::class)->verify($batch)['valid']);

        $this->get(route('traceability.show', ['code' => $batch->trace_code]))
            ->assertOk()
            ->assertSee('Đơn Dương, Lâm Đồng')
            ->assertSee('VietGAP')
            ->assertSee($batch->code)
            ->assertSee('Hành trình lô hàng');

        $this->get(route('traceability.show', ['code' => $invoice->code]))
            ->assertOk()
            ->assertSee('KẾT QUẢ TRUY XUẤT HÓA ĐƠN')
            ->assertSee($batch->code)
            ->assertDontSee('500.000 đ')
            ->assertDontSee('Đã thanh toán')
            ->assertDontSee('500.000')
            ->assertDontSee('Hồ sơ nội bộ');

        $this->get(route('traceability.show', ['code' => $invoice->trace_code]))
            ->assertOk()
            ->assertSee('KẾT QUẢ TRUY XUẤT HÓA ĐƠN')
            ->assertSee($batch->code)
            ->assertDontSee('500.000')
            ->assertDontSee('Đã thanh toán');

        $this->get(route('traceability.invoice-qr', $invoice->trace_code))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/svg+xml; charset=UTF-8')
            ->assertSee('<svg', false);

        $this->get(route('traceability.product-qr', $product->sku))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/svg+xml; charset=UTF-8')
            ->assertSee('<svg', false);

        $qrResponse = $this->get(route('traceability.qr', $batch->trace_code))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/svg+xml; charset=UTF-8')
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertSee('<svg', false);
        $configuredQr = $qrResponse->getContent();
        config(['traceability.public_url' => 'https://trace.example.test']);
        $this->assertNotSame(
            $configuredQr,
            $this->get(route('traceability.qr', $batch->trace_code))->getContent(),
        );

        $this->get(route('hoa-don.labels', $invoice))
            ->assertOk()
            ->assertSee('Tem truy xuất theo hóa đơn')
            ->assertSee(route('traceability.invoice-qr', $invoice->trace_code), false)
            ->assertSee(route('traceability.qr', $batch->trace_code), false);

        $this->actingAs($user)->get(route('hoa-don.show', $invoice))
            ->assertOk()
            ->assertSee(route('traceability.invoice-qr', $invoice->trace_code), false);

        $this->get(route('traceability.show', ['q' => 'cà chua bi']))
            ->assertOk()
            ->assertSee('KẾT QUẢ TRUY XUẤT SẢN PHẨM')
            ->assertSee('Cà chua bi')
            ->assertSee($batch->code)
            ->assertSee('Chứng từ nhập liên quan')
            ->assertSee(route('traceability.show', ['code' => $invoice->trace_code]), false)
            ->assertDontSee('500.000');
        $this->assertSame($initialOutputBufferLevel, ob_get_level());
    }

    public function test_expiration_date_cannot_precede_harvest_date(): void
    {
        $user = User::factory()->create();
        $supplier = Supplier::create(['name' => 'Nhà cung cấp thử nghiệm']);
        $product = Product::create([
            'sku' => 'NSX-TEST-02',
            'name' => 'Rau cải',
            'category' => 'Rau củ',
            'unit' => 'kg',
            'is_active' => true,
        ]);

        $this->actingAs($user)->from(route('hoa-don.create'))->post(route('hoa-don.store'), [
            'supplier_id' => $supplier->id,
            'issued_at' => '2026-10-30',
            'receiving_location' => 'Kho Đà Lạt',
            'status' => 'paid',
            'items' => [[
                'product_id' => $product->id,
                'quantity' => 3,
                'unit_price' => 10000,
                'origin' => 'Đà Lạt',
                'harvested_at' => '2026-10-29',
                'expires_at' => '2026-10-20',
            ]],
        ])->assertSessionHasErrors('items.0.expires_at');

        $this->assertDatabaseCount('invoices', 0);
        $this->assertDatabaseCount('batches', 0);
    }

    public function test_public_search_by_product_name_can_return_multiple_matches(): void
    {
        Product::create([
            'sku' => 'NSX-TEST-06',
            'name' => 'Cải xanh Đà Lạt',
            'category' => 'Rau củ',
            'unit' => 'kg',
            'is_active' => true,
        ]);
        Product::create([
            'sku' => 'NSX-TEST-07',
            'name' => 'Cải ngọt hữu cơ',
            'category' => 'Rau củ',
            'unit' => 'kg',
            'is_active' => true,
        ]);

        $this->get(route('traceability.show', ['q' => 'Cải']))
            ->assertOk()
            ->assertSee('2 sản phẩm phù hợp')
            ->assertSee('Cải xanh Đà Lạt')
            ->assertSee('Cải ngọt hữu cơ');
    }

    public function test_invoice_quantity_edits_and_stock_adjustments_keep_an_audit_trail(): void
    {
        $user = User::factory()->create();
        $supplier = Supplier::create(['name' => 'Hợp tác xã kiểm kê']);
        $product = Product::create([
            'sku' => 'NSX-TEST-08',
            'name' => 'Bí xanh',
            'category' => 'Rau củ',
            'unit' => 'kg',
            'is_active' => true,
        ]);

        $this->actingAs($user)->post(route('hoa-don.store'), [
            'supplier_id' => $supplier->id,
            'issued_at' => '2026-10-30',
            'receiving_location' => 'Kho Đà Lạt',
            'status' => 'paid',
            'items' => [[
                'product_id' => $product->id,
                'quantity' => 10,
                'unit_price' => 20000,
                'origin' => 'Đà Lạt',
                'harvested_at' => '2026-10-29',
                'expires_at' => '2026-11-05',
            ]],
        ])->assertRedirect();

        $invoice = Invoice::firstOrFail();
        $item = $invoice->items()->firstOrFail();
        $batch = $item->batch()->firstOrFail();

        $this->actingAs($user)->put(route('hoa-don.update', $invoice), [
            'status' => 'pending',
            'notes' => 'Đã đối chiếu chứng từ.',
            'reason' => 'Điều chỉnh số lượng theo biên bản kiểm đếm.',
            'items' => [[
                'id' => $item->id,
                'quantity' => 12,
                'unit_price' => 21000,
            ]],
        ])->assertRedirect(route('hoa-don.show', $invoice));

        $this->assertSame(12.0, (float) $item->fresh()->quantity);
        $this->assertSame(12.0, (float) $batch->fresh()->quantity);
        $this->assertSame(12.0, (float) $batch->fresh()->remaining_quantity);
        $this->assertSame(252000.0, (float) $invoice->fresh()->total_amount);
        $this->assertDatabaseHas('invoice_edits', [
            'invoice_id' => $invoice->id,
            'user_id' => $user->id,
            'reason' => 'Điều chỉnh số lượng theo biên bản kiểm đếm.',
        ]);

        $this->actingAs($user)->post(route('san-pham.inventory-adjustments.store', [$product, $batch]), [
            'direction' => 'decrease',
            'quantity' => 2,
            'reason' => 'Hao hụt được xác nhận khi kiểm kê.',
        ])->assertRedirect(route('san-pham.show', $product));

        $this->assertSame(10.0, (float) $batch->fresh()->remaining_quantity);
        $this->assertDatabaseHas('batch_inventory_adjustments', [
            'batch_id' => $batch->id,
            'user_id' => $user->id,
            'quantity_delta' => -2,
            'reason' => 'Hao hụt được xác nhận khi kiểm kê.',
        ]);

        $this->actingAs($user)->get(route('san-pham.show', $product))
            ->assertOk()
            ->assertSee('Tồn kho hiện tại')
            ->assertSee('10.000')
            ->assertSee($invoice->code)
            ->assertSee('Hao hụt được xác nhận khi kiểm kê.');
        $this->actingAs($user)->get(route('hoa-don.edit', $invoice))
            ->assertOk()
            ->assertSee('Chỉnh sửa '.$invoice->code)
            ->assertSee('Lý do chỉnh sửa');
        $this->actingAs($user)->get(route('hoa-don.index'))
            ->assertOk()
            ->assertSee(route('hoa-don.edit', $invoice), false)
            ->assertSee('Chỉnh sửa');

        $this->get(route('traceability.show', ['code' => $product->sku]))
            ->assertOk()
            ->assertSee($batch->code)
            ->assertDontSee('10.000')
            ->assertDontSee('Tồn kho hiện tại');
    }

    public function test_stock_adjustment_and_invoice_edit_cannot_reduce_stock_below_zero(): void
    {
        $user = User::factory()->admin()->create();
        $supplier = Supplier::create(['name' => 'Nhà cung cấp kiểm kê âm']);
        $product = Product::create([
            'sku' => 'NSX-TEST-09',
            'name' => 'Củ dền',
            'category' => 'Rau củ',
            'unit' => 'kg',
            'is_active' => true,
        ]);

        $this->actingAs($user)->post(route('hoa-don.store'), [
            'supplier_id' => $supplier->id,
            'issued_at' => '2026-10-30',
            'receiving_location' => 'Kho Đà Lạt',
            'status' => 'paid',
            'items' => [[
                'product_id' => $product->id,
                'quantity' => 3,
                'unit_price' => 10000,
                'origin' => 'Đà Lạt',
            ]],
        ])->assertRedirect();

        $invoice = Invoice::firstOrFail();
        $item = $invoice->items()->firstOrFail();
        $batch = $item->batch()->firstOrFail();

        $this->actingAs($user)->post(route('san-pham.inventory-adjustments.store', [$product, $batch]), [
            'direction' => 'decrease',
            'quantity' => 2,
            'reason' => 'Ghi nhận hao hụt khi kiểm kê.',
        ])->assertRedirect();

        $this->actingAs($user)->put(route('hoa-don.update', $invoice), [
            'status' => 'paid',
            'notes' => null,
            'reason' => 'Sửa lại lượng nhập sau đối chiếu.',
            'items' => [[
                'id' => $item->id,
                'quantity' => 1,
                'unit_price' => 10000,
            ]],
        ])->assertSessionHasErrors('items.0.quantity');

        $this->assertSame(3.0, (float) $item->fresh()->quantity);
        $this->assertSame(1.0, (float) $batch->fresh()->remaining_quantity);
        $this->assertDatabaseCount('invoice_edits', 0);

        $this->actingAs($user)->post(route('san-pham.inventory-adjustments.store', [$product, $batch]), [
            'direction' => 'decrease',
            'quantity' => 2,
            'reason' => 'Giảm nhiều hơn số lượng tồn còn lại.',
        ])->assertSessionHasErrors('quantity');

        $this->assertSame(1.0, (float) $batch->fresh()->remaining_quantity);
        $this->assertDatabaseCount('batch_inventory_adjustments', 1);
    }

    public function test_traceability_detects_an_event_that_was_changed_after_recording(): void
    {
        $user = User::factory()->admin()->create();
        $supplier = Supplier::create(['name' => 'Nhà cung cấp kiểm tra']);
        $product = Product::create([
            'sku' => 'NSX-TEST-03',
            'name' => 'Cải xanh',
            'category' => 'Rau củ',
            'unit' => 'kg',
            'is_active' => true,
        ]);

        $this->actingAs($user)->post(route('hoa-don.store'), [
            'supplier_id' => $supplier->id,
            'issued_at' => '2026-10-30',
            'receiving_location' => 'Kho Đà Lạt',
            'status' => 'paid',
            'items' => [[
                'product_id' => $product->id,
                'quantity' => 3,
                'unit_price' => 10000,
                'origin' => 'Đà Lạt',
                'harvested_at' => '2026-10-29',
                'expires_at' => '2026-11-05',
            ]],
        ])->assertRedirect();

        $batch = Batch::firstOrFail();
        $eventId = $batch->events()->value('id');
        DB::table('batch_events')->where('id', $eventId)->update(['details' => 'Nội dung đã bị sửa ngoài luồng.']);

        $this->assertFalse(app(BatchEventIntegrityService::class)->verify($batch)['valid']);
        $this->get(route('traceability.show', ['code' => $batch->trace_code]))
            ->assertOk()
            ->assertSee('Cần đối chiếu dữ liệu')
            ->assertSee('Không xác minh được toàn vẹn nhật ký');
    }

    public function test_staff_cannot_hide_a_batch_event_from_public_traceability(): void
    {
        $staff = User::factory()->create();
        $supplier = Supplier::create(['name' => 'Nhà cung cấp nhân viên']);
        $product = Product::create([
            'sku' => 'NSX-TEST-04',
            'name' => 'Rau muống',
            'category' => 'Rau củ',
            'unit' => 'kg',
            'is_active' => true,
        ]);

        $this->actingAs($staff)->post(route('hoa-don.store'), [
            'supplier_id' => $supplier->id,
            'issued_at' => '2026-10-30',
            'receiving_location' => 'Kho Đà Lạt',
            'status' => 'paid',
            'items' => [[
                'product_id' => $product->id,
                'quantity' => 3,
                'unit_price' => 10000,
                'origin' => 'Đà Lạt',
                'harvested_at' => '2026-10-29',
                'expires_at' => '2026-11-05',
            ]],
        ])->assertRedirect();

        $batch = Batch::firstOrFail();
        $this->actingAs($staff)->post(route('lo-hang.events.store', $batch), [
            'event_type' => 'quality_check',
            'event_at' => '2026-10-30T13:00',
            'location' => 'Kho Đà Lạt',
            'details' => 'Đã kiểm tra bao bì.',
            'is_public' => false,
        ])->assertRedirect();

        $this->assertDatabaseHas('batch_events', [
            'batch_id' => $batch->id,
            'event_type' => 'quality_check',
            'is_public' => true,
        ]);
    }

    public function test_private_admin_events_are_not_shown_on_the_public_traceability_page(): void
    {
        $admin = User::factory()->admin()->create();
        $supplier = Supplier::create(['name' => 'Nhà cung cấp riêng tư']);
        $product = Product::create([
            'sku' => 'NSX-TEST-05',
            'name' => 'Bí đỏ',
            'category' => 'Rau củ',
            'unit' => 'kg',
            'is_active' => true,
        ]);

        $this->actingAs($admin)->post(route('hoa-don.store'), [
            'supplier_id' => $supplier->id,
            'issued_at' => '2026-10-30',
            'receiving_location' => 'Kho Đà Lạt',
            'status' => 'paid',
            'items' => [[
                'product_id' => $product->id,
                'quantity' => 3,
                'unit_price' => 10000,
                'origin' => 'Đà Lạt',
                'harvested_at' => '2026-10-29',
                'expires_at' => '2026-11-05',
            ]],
        ])->assertRedirect();

        $batch = Batch::firstOrFail();
        $this->post(route('lo-hang.events.store', $batch), [
            'event_type' => 'quality_check',
            'event_at' => '2026-10-30T13:00',
            'location' => 'Khu vực kiểm tra nội bộ',
            'details' => 'Bản ghi chỉ dành cho bộ phận quản trị.',
            'is_public' => false,
        ])->assertRedirect();

        $this->get(route('traceability.show', ['code' => $batch->trace_code]))
            ->assertOk()
            ->assertDontSee('Bản ghi chỉ dành cho bộ phận quản trị.')
            ->assertDontSee('Khu vực kiểm tra nội bộ');
    }
}
