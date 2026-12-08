<?php

namespace App\Http\Controllers;

use App\Models\Batch;
use App\Models\Invoice;
use App\Models\Product;
use App\Models\SalesInvoice;
use App\Services\TraceabilityQrCodeService;
use Illuminate\Http\Response;

class BatchQrController extends Controller
{
    public function show(string $traceCode, TraceabilityQrCodeService $qrCodes): Response
    {
        $batch = Batch::query()->where('trace_code', $traceCode)->firstOrFail();

        return $this->render($batch->trace_code, 'traceability.show', $qrCodes);
    }

    public function showInvoice(string $traceCode, TraceabilityQrCodeService $qrCodes): Response
    {
        $invoice = Invoice::query()->where('trace_code', $traceCode)->firstOrFail();

        return $this->render($invoice->trace_code, 'traceability.show', $qrCodes);
    }

    public function showProduct(string $sku, TraceabilityQrCodeService $qrCodes): Response
    {
        $product = Product::query()->where('sku', $sku)->firstOrFail();

        return $this->render($product->sku, 'traceability.show', $qrCodes);
    }

    public function showSalesInvoice(string $traceCode, TraceabilityQrCodeService $qrCodes): Response
    {
        $invoice = SalesInvoice::query()->where('trace_code', $traceCode)->firstOrFail();

        return $this->render($invoice->trace_code, 'sales-trace.show', $qrCodes);
    }

    private function render(string $traceCode, string $route, TraceabilityQrCodeService $qrCodes): Response
    {
        return response($qrCodes->svg($traceCode, $route), 200, [
            'Content-Type' => 'image/svg+xml; charset=UTF-8',
            'Cache-Control' => 'no-store',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; style-src 'unsafe-inline'; sandbox",
        ]);
    }
}
