<?php

namespace App\Http\Controllers;

use App\Models\SalesOrder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CustomerOrderController extends Controller
{
    public function index(Request $request): View
    {
        $orders = $request->user()->salesOrders()
            ->with('invoice')
            ->withCount('items')
            ->latest('placed_at')
            ->paginate(10);

        return view('customers.orders', compact('orders'));
    }

    public function show(Request $request, SalesOrder $salesOrder): View
    {
        $order = $request->user()->salesOrders()
            ->with(['invoice', 'items.product', 'items.allocations.batch'])
            ->whereKey($salesOrder->id)
            ->firstOrFail();

        return view('customers.order-show', compact('order'));
    }
}
