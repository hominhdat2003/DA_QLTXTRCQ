<?php

namespace Tests\Feature;

use App\Models\Batch;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Product;
use App\Models\SalesInvoice;
use App\Models\SalesOrder;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class CustomerSalesTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_add_a_product_to_the_cart_and_open_checkout(): void
    {
        [$product, $user, $supplier] = $this->createSellableProduct();
        $this->createBatch($product, $user, $supplier, 5, now()->addDays(3)->toDateString());

        $this->get(route('catalog.show', $product->sku))
            ->assertOk()
            ->assertSee('50.000 đ')
            ->assertSee(route('cart.store'), false);
        $this->post(route('cart.store'), [
            'product_id' => $product->id,
            'quantity' => 1.5,
        ])->assertRedirect(route('cart.index'));
        $this->get(route('cart.index'))
            ->assertOk()
            ->assertSee($product->name)
            ->assertSee('75.000 đ');
        $this->get(route('checkout.create'))->assertRedirect(route('customer.login'));
        $this->actingAs($this->createCustomer());
        $this->get(route('checkout.create'))
            ->assertOk()
            ->assertSee('Thông tin nhận hàng');
    }

    public function test_customer_order_creates_sales_invoice_and_allocates_stock_by_batch(): void
    {
        [$product, $user, $supplier] = $this->createSellableProduct();
        $olderBatch = $this->createBatch($product, $user, $supplier, 2, now()->addDays(2)->toDateString());
        $newerBatch = $this->createBatch($product, $user, $supplier, 3, now()->addDays(5)->toDateString());

        $customer = $this->createCustomer();
        $response = $this->actingAs($customer)->withSession(['cart' => [$product->id => 4]])->post(route('checkout.store'), [
            'customer_name' => 'Nguyễn Văn Minh',
            'customer_phone' => '0912345678',
            'delivery_address' => '12 Đường Xanh, Đà Lạt',
        ]);

        $order = SalesOrder::with('invoice')->firstOrFail();
        $invoice = $order->invoice;
        $response->assertRedirect(route('sales-trace.show', $invoice->trace_code));
        $this->assertSame('pending', $order->status);
        $this->assertSame($customer->id, $order->customer_id);
        $this->assertSame(4.0, (float) $order->items()->firstOrFail()->quantity);
        $this->assertSame(200000.0, (float) $invoice->total_amount);
        $this->assertSame(0.0, (float) $olderBatch->fresh()->remaining_quantity);
        $this->assertSame(1.0, (float) $newerBatch->fresh()->remaining_quantity);
        $this->assertDatabaseCount('sales_order_batch_allocations', 2);

        $this->get(route('sales-trace.show', $invoice->trace_code))
            ->assertOk()
            ->assertSee($order->order_number)
            ->assertSee($invoice->invoice_number)
            ->assertSee('Tải hóa đơn PDF')
            ->assertSee(route('customer.orders.pdf', $order), false)
            ->assertSee('N***** V** M***')
            ->assertSee($olderBatch->code)
            ->assertSee($newerBatch->code)
            ->assertDontSee('Nguyễn Văn Minh')
            ->assertDontSee('0912345678')
            ->assertDontSee('12 Đường Xanh, Đà Lạt')
            ->assertDontSee('remaining_quantity');

        $this->actingAs($this->createCustomer())
            ->get(route('sales-trace.show', $invoice->trace_code))
            ->assertOk()
            ->assertDontSee('Tải hóa đơn PDF');

        $this->get(route('sales.invoice-qr', $invoice->trace_code))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/svg+xml; charset=UTF-8')
            ->assertSee('<svg', false);
    }

    public function test_insufficient_stock_rolls_back_order_invoice_and_batch_changes(): void
    {
        [$product, $user, $supplier] = $this->createSellableProduct();
        $batch = $this->createBatch($product, $user, $supplier, 2, now()->addDays(3)->toDateString());

        $this->actingAs($this->createCustomer())->withSession(['cart' => [$product->id => 3]])
            ->from(route('checkout.create'))
            ->post(route('checkout.store'), [
                'customer_name' => 'Khách Mẫu',
                'customer_phone' => '0912345678',
                'delivery_address' => '12 Đường Xanh, Đà Lạt',
            ])
            ->assertRedirect(route('checkout.create'))
            ->assertSessionHasErrors('cart');

        $this->assertDatabaseCount('sales_orders', 0);
        $this->assertDatabaseCount('sales_invoices', 0);
        $this->assertDatabaseCount('sales_order_items', 0);
        $this->assertSame(2.0, (float) $batch->fresh()->remaining_quantity);
    }

    public function test_expired_batches_are_not_sold_or_counted_as_available(): void
    {
        [$product, $user, $supplier] = $this->createSellableProduct();
        $batch = $this->createBatch($product, $user, $supplier, 5, now()->subDay()->toDateString());

        $this->get(route('catalog.show', $product->sku))
            ->assertOk()
            ->assertSee('Tạm hết hàng');
        $this->actingAs($this->createCustomer())->withSession(['cart' => [$product->id => 1]])
            ->from(route('checkout.create'))
            ->post(route('checkout.store'), [
                'customer_name' => 'Khách Mẫu',
                'customer_phone' => '0912345678',
                'delivery_address' => '12 Đường Xanh, Đà Lạt',
            ])
            ->assertRedirect(route('checkout.create'))
            ->assertSessionHasErrors('cart');

        $this->assertDatabaseCount('sales_orders', 0);
        $this->assertSame(5.0, (float) $batch->fresh()->remaining_quantity);
    }

    public function test_cancelling_a_customer_order_restores_reserved_quantities_and_records_history(): void
    {
        [$product, $user, $supplier] = $this->createSellableProduct();
        $batch = $this->createBatch($product, $user, $supplier, 5, now()->addDays(3)->toDateString());
        $this->actingAs($this->createCustomer())->withSession(['cart' => [$product->id => 2]])->post(route('checkout.store'), [
            'customer_name' => 'Khách Mẫu',
            'customer_phone' => '0912345678',
            'delivery_address' => '12 Đường Xanh, Đà Lạt',
        ])->assertRedirect();
        $order = SalesOrder::firstOrFail();
        $this->assertSame(3.0, (float) $batch->fresh()->remaining_quantity);

        $staff = User::factory()->create();
        $this->actingAs($staff)->put(route('don-hang-quan-tri.update', $order), [
            'status' => 'confirmed',
            'reason' => 'Đã xác nhận đơn qua điện thoại.',
        ])->assertRedirect(route('don-hang-quan-tri.show', $order));
        $this->actingAs($staff)->put(route('don-hang-quan-tri.update', $order), [
            'status' => 'cancelled',
            'reason' => 'Khách yêu cầu hủy đơn hàng.',
        ])->assertRedirect(route('don-hang-quan-tri.show', $order));

        $this->assertSame('cancelled', $order->fresh()->status);
        $this->assertSame(5.0, (float) $batch->fresh()->remaining_quantity);
        $this->assertDatabaseCount('sales_order_status_histories', 3);
    }

    public function test_completing_an_order_records_public_dispatch_event_for_traceability(): void
    {
        [$product, $user, $supplier] = $this->createSellableProduct();
        $batch = $this->createBatch($product, $user, $supplier, 5, now()->addDays(3)->toDateString());
        $this->actingAs($this->createCustomer())->withSession(['cart' => [$product->id => 1]])->post(route('checkout.store'), [
            'customer_name' => 'Khách Mẫu',
            'customer_phone' => '0912345678',
            'delivery_address' => '12 Đường Xanh, Đà Lạt',
        ])->assertRedirect();
        $order = SalesOrder::firstOrFail();
        $staff = User::factory()->create();
        $this->actingAs($staff)->put(route('don-hang-quan-tri.update', $order), [
            'status' => 'confirmed',
            'reason' => 'Đã xác nhận tồn và chuẩn bị đơn.',
        ])->assertRedirect();
        $this->actingAs($staff)->put(route('don-hang-quan-tri.update', $order), [
            'status' => 'completed',
            'reason' => 'Đơn đã được giao cho khách.',
        ])->assertRedirect();

        $invoice = SalesInvoice::firstOrFail();
        $this->assertDatabaseHas('batch_events', [
            'batch_id' => $batch->id,
            'event_type' => 'dispatch',
            'reference_code' => $invoice->invoice_number,
            'is_public' => true,
        ]);
        $this->get(route('sales-trace.show', $invoice->trace_code))
            ->assertOk()
            ->assertSee('Xuất vận chuyển')
            ->assertSee($order->order_number);
        $this->actingAs($staff)->put(route('don-hang-quan-tri.update', $order), [
            'status' => 'cancelled',
            'reason' => 'Thử hủy đơn đã hoàn tất.',
        ])->assertSessionHasErrors('status');
        $this->assertSame(4.0, (float) $batch->fresh()->remaining_quantity);
    }

    private function createSellableProduct(): array
    {
        $user = User::factory()->admin()->create();
        $supplier = Supplier::create(['name' => 'Hợp tác xã bán hàng']);
        $product = Product::create([
            'sku' => 'SALE-'.Str::upper(Str::random(6)),
            'name' => 'Rau bán thử',
            'category' => 'Rau củ',
            'unit' => 'kg',
            'sale_price' => 50000,
            'is_active' => true,
        ]);

        return [$product, $user, $supplier];
    }

    private function createCustomer(): User
    {
        return User::factory()->create(['role' => 'customer']);
    }

    private function createBatch(Product $product, User $user, Supplier $supplier, float $quantity, string $expiresAt): Batch
    {
        $invoice = Invoice::create([
            'code' => 'IN-'.Str::upper(Str::random(8)),
            'trace_code' => Str::random(40),
            'supplier_id' => $supplier->id,
            'user_id' => $user->id,
            'issued_at' => now()->toDateString(),
            'receiving_location' => 'Kho thử nghiệm',
            'status' => 'paid',
            'total_amount' => $quantity * 30000,
        ]);
        $item = InvoiceItem::create([
            'invoice_id' => $invoice->id,
            'product_id' => $product->id,
            'quantity' => $quantity,
            'unit_price' => 30000,
            'line_total' => $quantity * 30000,
        ]);

        return Batch::create([
            'code' => 'LOT-'.Str::upper(Str::random(8)),
            'trace_code' => Str::random(40),
            'product_id' => $product->id,
            'invoice_item_id' => $item->id,
            'origin' => 'Đà Lạt',
            'expires_at' => $expiresAt,
            'quantity' => $quantity,
            'remaining_quantity' => $quantity,
        ]);
    }
}
