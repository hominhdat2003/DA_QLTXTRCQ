<?php

namespace Tests\Feature;

use App\Models\Batch;
use App\Models\Invoice;
use App\Models\Supplier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoPurchaseInvoiceSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_purchase_invoices_are_repeatable_and_do_not_create_sellable_stock(): void
    {
        $this->seed();
        $this->seed();

        $invoices = Invoice::query()
            ->whereIn('code', [
                'HD-DEMO-NHAP-001',
                'HD-DEMO-NHAP-002',
                'HD-DEMO-NHAP-003',
                'HD-DEMO-NHAP-004',
                'HD-DEMO-NHAP-005',
            ])
            ->with('supplier')
            ->get();

        $this->assertCount(5, $invoices);
        $this->assertSame(15, $invoices->sum(fn (Invoice $invoice): int => $invoice->items()->count()));
        $this->assertSame(
            0.0,
            (float) Batch::query()->where('code', 'like', 'DEMO-IN-%')->sum('remaining_quantity'),
        );
        $this->assertSame(0, Batch::query()
            ->where('code', 'like', 'DEMO-IN-%')
            ->withCount('events')
            ->get()
            ->sum('events_count'));

        $this->assertEqualsCanonicalizing([
            'Công ty TNHH Đà Lạt GAP',
            'Vina T&T Group',
            'The Fruit Republic',
            'Nafoods Group',
            'Organica',
        ], $invoices->pluck('supplier.name')->all());

        foreach ($invoices as $invoice) {
            $this->assertSame(Supplier::TYPE_PUBLIC_REFERENCE, $invoice->supplier->record_type);
            $this->assertSame('pending', $invoice->status);
            $this->assertStringContainsString('KHÔNG PHẢI GIAO DỊCH THẬT', $invoice->notes);
        }
    }

    public function test_demo_invoice_list_and_details_are_clearly_labeled(): void
    {
        $this->seed();
        $invoice = Invoice::query()->where('code', 'HD-DEMO-NHAP-001')->firstOrFail();

        $this->actingAs(\App\Models\User::factory()->admin()->create())
            ->get(route('hoa-don.index'))
            ->assertOk()
            ->assertSee('HD-DEMO-NHAP-001')
            ->assertSee('Hóa đơn minh họa · không phải giao dịch thật')
            ->assertSee('Công ty TNHH Đà Lạt GAP');

        $this->get(route('hoa-don.show', $invoice))
            ->assertOk()
            ->assertSee('Hóa đơn minh họa · không phải giao dịch thật')
            ->assertSee('không xác nhận đơn vị này đã cung cấp hàng cho cửa hàng');
    }
}
