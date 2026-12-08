<?php

namespace App\Http\Controllers;

use App\Models\SalesOrder;
use App\Services\TraceabilityQrCodeService;
use Barryvdh\DomPDF\Facade\Pdf;
use Symfony\Component\HttpFoundation\Response;

class SalesInvoicePdfController extends Controller
{
    public function download(SalesOrder $salesOrder, TraceabilityQrCodeService $qrCodes): Response
    {
        $salesOrder->load(['invoice', 'items.product', 'items.allocations.batch']);

        return Pdf::loadView('sales.invoice-pdf', [
            'order' => $salesOrder,
            'qrSvg' => $qrCodes->svg($salesOrder->trace_code, 'sales-trace.show'),
        ])
            ->setPaper('a4')
            ->download($salesOrder->invoice->invoice_number.'.pdf');
    }

    public function downloadForCustomer(SalesOrder $salesOrder, TraceabilityQrCodeService $qrCodes): Response
    {
        abort_unless($salesOrder->customer_id === auth()->id(), 404);

        return $this->download($salesOrder, $qrCodes);
    }
}
