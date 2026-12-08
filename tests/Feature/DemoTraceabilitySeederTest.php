<?php

namespace Tests\Feature;

use App\Models\Batch;
use App\Models\Product;
use App\Models\Supplier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoTraceabilitySeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_sample_catalog_products_have_idempotent_demo_batches_without_sellable_stock(): void
    {
        $this->seed();
        $this->seed();

        $products = Product::query()->whereIn('sku', $this->sampleSkus())->get();

        $this->assertCount(13, $products);
        $this->assertSame(13, Batch::query()->whereIn('code', array_map(
            fn (string $sku): string => 'DEMO-'.$sku,
            $this->sampleSkus(),
        ))->count());
        $this->assertSame(0.0, (float) Batch::query()
            ->whereIn('code', array_map(fn (string $sku): string => 'DEMO-'.$sku, $this->sampleSkus()))
            ->sum('remaining_quantity'));
        $this->assertSame(0, Batch::query()
            ->whereIn('code', array_map(fn (string $sku): string => 'DEMO-'.$sku, $this->sampleSkus()))
            ->withCount('events')
            ->get()
            ->sum('events_count'));
    }

    public function test_sample_product_can_be_traced_by_sku_and_batch_qr(): void
    {
        $this->seed();
        $batch = Batch::query()->where('code', 'DEMO-NSX-003')->firstOrFail();

        $this->get(route('traceability.show', ['code' => 'NSX-003']))
            ->assertOk()
            ->assertSee('Khoai tây')
            ->assertSee('DEMO-NSX-003')
            ->assertSee('Lô dữ liệu mô phỏng')
            ->assertSee('Nguồn dữ liệu demo - chưa xác minh')
            ->assertSee('Chưa có nhật ký công khai');

        $this->get(route('traceability.qr', $batch->trace_code))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/svg+xml; charset=UTF-8')
            ->assertSee('<svg', false);

        $this->get(route('catalog.show', 'NSX-003'))
            ->assertOk()
            ->assertSee('DEMO-NSX-003')
            ->assertSee(route('traceability.show', ['code' => $batch->trace_code]), false)
            ->assertSee('Thêm vào giỏ hàng');
    }

    public function test_all_sample_catalog_products_can_be_ordered_from_demo_inventory(): void
    {
        $this->seed();
        $this->seed();

        $products = Product::query()
            ->whereIn('sku', array_merge(['NSX-001'], $this->sampleSkus()))
            ->get();

        $this->assertCount(14, $products);
        $firstPage = $this->get(route('catalog.index'))->assertOk();
        $secondPage = $this->get(route('catalog.index', ['page' => 2]))->assertOk();
        $availableLabels = substr_count($firstPage->getContent(), 'Có thể đặt hàng')
            + substr_count($secondPage->getContent(), 'Có thể đặt hàng');
        $this->assertSame(14, $availableLabels);

        foreach ($products as $product) {
            $this->assertGreaterThan(0, $product->availableBatches()->sum('remaining_quantity'), $product->sku);
            $this->get(route('catalog.show', $product->sku))
                ->assertOk()
                ->assertSee('Thêm vào giỏ hàng');
        }
    }

    public function test_legacy_sample_supplier_and_batch_are_also_labeled_as_demo(): void
    {
        $this->seed();

        $this->assertSame(
            Supplier::TYPE_DEMO,
            Supplier::where('name', 'Hợp tác xã Nông nghiệp Xanh')->value('record_type'),
        );
        $this->assertSame('Cà chua bi', Product::where('sku', 'NSX-001')->value('name'));

        $this->get(route('traceability.show', ['code' => 'NSX-001']))
            ->assertOk()
            ->assertSee('Lô dữ liệu mô phỏng');

        $response = $this->postJson(route('traceability.chatbot'), [
            'question' => 'Cà chua bi trồng ở đâu?',
        ])->assertOk();

        $this->assertStringContainsString('dữ liệu mô phỏng', $response->json('answer'));
    }

    public function test_chatbot_identifies_sample_lots_as_unverified_demo_data(): void
    {
        $this->seed();

        $answer = $this->postJson(route('traceability.chatbot'), [
            'question' => 'Khoai tây trồng ở đâu?',
        ])->assertOk()->json('answer');

        $this->assertStringContainsString('Lô DEMO-STOCK-NSX-003: vùng trồng Dữ liệu demo - vùng trồng chưa xác minh; nhà cung cấp Nguồn dữ liệu demo - chưa xác minh.', $answer);
        $this->assertStringContainsString('Lô DEMO-NSX-003: vùng trồng Dữ liệu demo - vùng trồng chưa xác minh; nhà cung cấp Nguồn dữ liệu demo - chưa xác minh.', $answer);
        $this->assertStringContainsString('Lô DEMO-IN-001-NSX-003: vùng trồng Dữ liệu mô phỏng - nguồn gốc chưa xác minh; hồ sơ nhà cung cấp tham khảo Công ty TNHH Đà Lạt GAP (không xác nhận giao dịch).', $answer);
        $this->assertStringContainsString('Lưu ý: lô hiển thị là dữ liệu mô phỏng, chưa xác minh và không đại diện cho nguồn gốc thực tế.', $answer);
    }

    private function sampleSkus(): array
    {
        return array_map(fn (int $number): string => sprintf('NSX-%03d', $number), range(2, 14));
    }
}
