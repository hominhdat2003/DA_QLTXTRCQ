<?php

namespace App\Http\Controllers;

use App\Models\Batch;
use App\Models\Invoice;
use App\Models\Product;
use App\Models\Supplier;
use Illuminate\Contracts\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        return view('dashboard', [
            'productCount' => Product::where('is_active', true)->count(),
            'supplierCount' => Supplier::count(),
            'invoiceCount' => Invoice::whereMonth('issued_at', now()->month)
                ->whereYear('issued_at', now()->year)
                ->count(),
            'inventoryValue' => Batch::join('invoice_items', 'batches.invoice_item_id', '=', 'invoice_items.id')
                ->selectRaw('COALESCE(SUM(batches.remaining_quantity * invoice_items.unit_price), 0) as value')
                ->value('value'),
            'recentInvoices' => Invoice::with(['supplier', 'user'])
                ->withCount('items')
                ->latest('issued_at')
                ->limit(6)
                ->get(),
            'expiringBatches' => Batch::with('product')
                ->where('remaining_quantity', '>', 0)
                ->whereNotNull('expires_at')
                ->whereBetween('expires_at', [today(), today()->addDays(7)])
                ->orderBy('expires_at')
                ->limit(6)
                ->get(),
        ]);
    }
}
