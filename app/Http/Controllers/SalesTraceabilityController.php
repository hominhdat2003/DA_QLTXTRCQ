<?php

namespace App\Http\Controllers;

use App\Models\SalesInvoice;
use App\Models\SalesOrderItem;
use App\Services\BatchEventIntegrityService;
use Illuminate\View\View;

class SalesTraceabilityController extends Controller
{
    public function show(string $traceCode, BatchEventIntegrityService $integrity): View
    {
        $invoice = SalesInvoice::query()
            ->where('trace_code', $traceCode)
            ->with([
                'order.items.product',
                'order.items.allocations.batch.invoiceItem.invoice.supplier',
                'order.items.allocations.batch.events' => fn ($events) => $events->where('is_public', true)->with('user'),
            ])
            ->firstOrFail();
        $order = $invoice->order;
        $batches = $order->items->flatMap(fn (SalesOrderItem $item) => $item->allocations->pluck('batch'))->unique('id')->values();
        $integrityChecks = $batches->mapWithKeys(fn ($batch) => [$batch->id => $integrity->verify($batch)]);
        $maskedCustomerName = $order->maskedCustomerName();

        return view('sales.public-invoice', compact('invoice', 'order', 'batches', 'integrityChecks', 'maskedCustomerName'));
    }
}
