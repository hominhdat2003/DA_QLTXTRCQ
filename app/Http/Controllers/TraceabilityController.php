<?php

namespace App\Http\Controllers;

use App\Models\Batch;
use App\Models\Invoice;
use App\Models\Product;
use App\Services\BatchEventIntegrityService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TraceabilityController extends Controller
{
    public function show(Request $request, BatchEventIntegrityService $integrity, ?string $code = null): View
    {
        $query = trim($code ?? $request->string('q')->toString());
        $batch = null;
        $product = null;
        $products = collect();
        $invoice = null;
        $batches = collect();

        if ($query !== '') {
            $batch = Batch::with([
                'product',
                'invoiceItem.invoice.supplier',
                'events' => fn ($events) => $events->where('is_public', true)->with('user'),
            ])->where('trace_code', $query)
                ->first();

            if ($batch) {
                $product = $batch->product;
                $batches = collect([$batch]);
            } else {
                $invoice = Invoice::with([
                    'supplier',
                    'items.product',
                    'items.batch.product',
                    'items.batch.invoiceItem.invoice.supplier',
                    'items.batch.events' => fn ($events) => $events->where('is_public', true)->with('user'),
                ])->where(fn ($invoices) => $invoices
                    ->where('trace_code', $query)
                    ->orWhere('code', $query))
                    ->first();

                if ($invoice) {
                    $batches = $invoice->items->pluck('batch')->filter()->values();
                } else {
                    $products = Product::where('sku', $query)->get();
                    $product = $products->first();
                    if (! $product) {
                        $products = Product::query()
                            ->whereRaw('LOWER(name) LIKE LOWER(?)', ['%'.$query.'%'])
                            ->orderBy('name')
                            ->limit(30)
                            ->get();
                        $product = $products->count() === 1 ? $products->first() : null;
                    }

                    $products->load([
                        'batches' => fn ($batches) => $batches
                            ->with(['product', 'invoiceItem.invoice.supplier'])
                            ->with(['events' => fn ($events) => $events->where('is_public', true)->with('user')])
                            ->latest(),
                    ]);
                    $batches = $products->flatMap(fn (Product $matchedProduct) => $matchedProduct->batches)->values();
                }
            }
        }
        $integrityChecks = $batches
            ->filter()
            ->mapWithKeys(fn (Batch $batch): array => [$batch->id => $integrity->verify($batch)]);

        return view('traceability.show', [
            'query' => $query,
            'batch' => $batch,
            'invoice' => $invoice,
            'product' => $product,
            'products' => $products,
            'batches' => $batches,
            'integrityChecks' => $integrityChecks,
        ]);
    }
}
