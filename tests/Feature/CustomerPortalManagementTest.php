<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\SalesInvoice;
use App\Models\SalesOrder;
use App\Models\SalesOrderItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class CustomerPortalManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_customers_only_see_their_own_order_history_and_documents(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $otherCustomer = User::factory()->create(['role' => 'customer']);
        $order = $this->createOrder($customer);
        $otherOrder = $this->createOrder($otherCustomer);

        $this->actingAs($customer)
            ->get(route('customer.orders.index'))
            ->assertOk()
            ->assertSee($order->order_number)
            ->assertDontSee($otherOrder->order_number);

        $this->get(route('customer.orders.show', $otherOrder))->assertNotFound();
        $this->get(route('customer.orders.pdf', $otherOrder))->assertNotFound();
    }

    public function test_administrators_manage_categories_and_staff_are_denied(): void
    {
        $category = ProductCategory::create(['name' => 'Rau củ']);
        $product = Product::create([
            'sku' => 'TEST-001',
            'name' => 'Cà chua',
            'category' => $category->name,
            'unit' => 'kg',
            'sale_price' => 10000,
            'is_active' => true,
        ]);
        $admin = User::factory()->admin()->create();
        $staff = User::factory()->create();

        $this->actingAs($admin)->get(route('danh-muc.index'))->assertOk();
        $this->actingAs($staff)->get(route('danh-muc.index'))->assertForbidden();
        $this->actingAs($admin)->put(route('danh-muc.update', $category), [
            'name' => 'Rau quả',
            'description' => 'Danh mục đã đổi tên.',
        ])->assertRedirect(route('danh-muc.index'));

        $this->assertSame('Rau quả', $product->fresh()->category);
        $this->assertDatabaseHas('product_categories', ['name' => 'Rau quả']);
    }

    public function test_administrators_can_view_customer_management_and_sales_reports(): void
    {
        $admin = User::factory()->admin()->create();
        $staff = User::factory()->create();

        $this->actingAs($admin)->get(route('khach-hang-quan-tri.index'))->assertOk();
        $this->get(route('bao-cao-ban-hang'))->assertOk()->assertSee('Báo cáo bán hàng');
        $this->actingAs($staff)->get(route('bao-cao-ban-hang'))->assertForbidden();
        $this->actingAs($staff)->get(route('khach-hang-quan-tri.index'))->assertForbidden();
    }

    public function test_administrators_can_lock_customer_accounts(): void
    {
        $admin = User::factory()->admin()->create();
        $customer = User::factory()->create(['role' => 'customer']);

        $this->actingAs($admin)
            ->patch(route('khach-hang-quan-tri.status', $customer))
            ->assertRedirect(route('khach-hang-quan-tri.show', $customer));

        $this->assertFalse($customer->fresh()->is_active);
        $this->actingAs($customer->fresh())->get(route('customer.orders.index'))->assertForbidden();
    }

    public function test_sales_report_aggregates_the_requested_period_and_excludes_cancelled_orders(): void
    {
        $admin = User::factory()->admin()->create();
        $customer = User::factory()->create(['role' => 'customer']);
        $completed = $this->createOrder($customer);
        $completed->update(['status' => 'completed', 'total_amount' => 50000]);
        $pending = $this->createOrder($customer);
        $pending->update(['total_amount' => 25000]);
        $cancelled = $this->createOrder($customer);
        $cancelled->update(['status' => 'cancelled', 'total_amount' => 90000]);
        $oldOrder = $this->createOrder($customer);
        $oldOrder->update(['total_amount' => 120000, 'placed_at' => now()->subMonth()]);

        $product = Product::create([
            'sku' => 'REPORT-001',
            'name' => 'Rau báo cáo',
            'category' => 'Rau củ',
            'unit' => 'kg',
            'sale_price' => 25000,
            'is_active' => true,
        ]);
        foreach ([[$completed, 2, 50000], [$pending, 1, 25000], [$cancelled, 9, 90000], [$oldOrder, 8, 120000]] as [$order, $quantity, $lineTotal]) {
            SalesOrderItem::create([
                'sales_order_id' => $order->id,
                'product_id' => $product->id,
                'quantity' => $quantity,
                'unit_price' => 25000,
                'line_total' => $lineTotal,
            ]);
        }

        $this->actingAs($admin)
            ->get(route('bao-cao-ban-hang', [
                'from' => now()->startOfMonth()->toDateString(),
                'to' => now()->toDateString(),
            ]))
            ->assertOk()
            ->assertSee('action="'.route('bao-cao-ban-hang').'"', false)
            ->assertSee('type="submit"', false)
            ->assertSee('Xem báo cáo')
            ->assertSee('75.000 đ')
            ->assertSee('3.000 kg');
    }

    public function test_sales_invoice_can_be_downloaded_as_a_pdf(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $order = $this->createOrder($customer);
        $product = Product::create([
            'sku' => 'PDF-ORDER-001',
            'name' => 'Cam sành',
            'category' => 'Trái cây',
            'unit' => 'kg',
            'sale_price' => 38000,
            'is_active' => true,
        ]);
        SalesOrderItem::create([
            'sales_order_id' => $order->id,
            'product_id' => $product->id,
            'quantity' => 2.5,
            'unit_price' => 38000,
            'line_total' => 95000,
        ]);
        $order->update(['total_amount' => 95000]);
        $order->invoice->update(['total_amount' => 95000]);

        $staff = User::factory()->create();
        $this->actingAs($staff)
            ->get(route('don-hang-quan-tri.show', $order))
            ->assertOk()
            ->assertSee($order->order_number)
            ->assertSee($order->invoice->invoice_number)
            ->assertSee($product->name)
            ->assertSee('2.500 kg')
            ->assertSee('Tải hóa đơn PDF')
            ->assertSee(route('don-hang-quan-tri.pdf', $order), false);

        $staffPdf = $this->actingAs($staff)
            ->get(route('don-hang-quan-tri.pdf', $order))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $staffPdf->getContent());

        $customerPdf = $this->actingAs($customer)
            ->get(route('customer.orders.pdf', $order))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $customerPdf->getContent());
    }

    private function createOrder(User $customer): SalesOrder
    {
        $order = SalesOrder::create([
            'order_number' => 'DH-'.Str::upper(Str::random(8)),
            'trace_code' => Str::random(48),
            'customer_id' => $customer->id,
            'customer_name' => $customer->name,
            'customer_phone' => '0912345678',
            'delivery_address' => '12 Đường Xanh, Đà Lạt',
            'status' => 'pending',
            'total_amount' => 0,
            'placed_at' => now(),
        ]);
        SalesInvoice::create([
            'sales_order_id' => $order->id,
            'invoice_number' => 'BH-'.Str::upper(Str::random(8)),
            'trace_code' => $order->trace_code,
            'total_amount' => 0,
            'issued_at' => now(),
        ]);

        return $order;
    }
}
