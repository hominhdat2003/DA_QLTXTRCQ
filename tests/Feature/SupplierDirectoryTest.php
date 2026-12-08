<?php

namespace Tests\Feature;

use App\Models\Supplier;
use App\Models\User;
use Database\Seeders\PublicSupplierSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SupplierDirectoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_supplier_seeder_is_repeatable_and_keeps_source_notes(): void
    {
        $this->seed(PublicSupplierSeeder::class);
        $this->seed(PublicSupplierSeeder::class);

        $this->assertDatabaseCount('suppliers', 5);
        $supplier = Supplier::where('name', 'Công ty TNHH Đà Lạt GAP')->firstOrFail();

        $this->assertSame('https://www.dalatgap.com/gioi-thieu/', $supplier->source_url);
        $this->assertSame(Supplier::TYPE_PUBLIC_REFERENCE, $supplier->record_type);
        $this->assertStringContainsString('không phải xác minh độc lập', $supplier->notes);
    }

    public function test_administrator_can_view_public_supplier_sources(): void
    {
        $this->seed(PublicSupplierSeeder::class);

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('nha-cung-cap.index'))
            ->assertOk()
            ->assertSee('Công ty TNHH Đà Lạt GAP')
            ->assertSee('Mở nguồn công khai')
            ->assertSee('https://www.dalatgap.com/gioi-thieu/', false)
            ->assertSee('Hồ sơ tham khảo công khai')
            ->assertSee('chưa xác nhận quan hệ cung ứng');
    }

    public function test_public_reference_suppliers_cannot_be_used_for_real_purchase_invoices(): void
    {
        $initialOutputBufferLevel = ob_get_level();
        $this->seed(PublicSupplierSeeder::class);
        $reference = Supplier::where('record_type', Supplier::TYPE_PUBLIC_REFERENCE)->firstOrFail();
        $operational = Supplier::create(['name' => 'Nhà cung cấp vận hành']);

        $this->actingAs(User::factory()->admin()->create())
            ->postJson(route('hoa-don.store'), ['supplier_id' => $reference->id])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('supplier_id');

        $this->assertDatabaseMissing('invoices', ['supplier_id' => $reference->id]);
        $this->assertSame(Supplier::TYPE_OPERATIONAL, $operational->record_type);
        $this->assertSame($initialOutputBufferLevel, ob_get_level());
        $this->assertSame($initialOutputBufferLevel, ob_get_level());
    }
}
