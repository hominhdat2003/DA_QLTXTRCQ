<?php

namespace App\Http\Controllers;

use App\Models\SalesOrder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SalesReportController extends Controller
{
    public function __invoke(Request $request): View
    {
        $filters = $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
        ]);
        $from = $filters['from'] ?? now()->startOfMonth()->toDateString();
        $to = $filters['to'] ?? now()->toDateString();

        if ($from > $to) {
            throw ValidationException::withMessages(['from' => 'Ngày bắt đầu phải trước hoặc bằng ngày kết thúc.']);
        }

        $orders = SalesOrder::query()
            ->whereDate('placed_at', '>=', $from)
            ->whereDate('placed_at', '<=', $to);
        $revenueOrders = (clone $orders)->whereNotIn('status', ['cancelled']);
        $topProducts = DB::table('sales_order_items')
            ->join('sales_orders', 'sales_orders.id', '=', 'sales_order_items.sales_order_id')
            ->join('products', 'products.id', '=', 'sales_order_items.product_id')
            ->whereDate('sales_orders.placed_at', '>=', $from)
            ->whereDate('sales_orders.placed_at', '<=', $to)
            ->whereNotIn('sales_orders.status', ['cancelled'])
            ->select(
                'products.name',
                'products.unit',
                DB::raw('SUM(sales_order_items.quantity) as quantity_sold'),
                DB::raw('SUM(sales_order_items.line_total) as revenue'),
            )
            ->groupBy('products.id', 'products.name', 'products.unit')
            ->orderByDesc('revenue')
            ->limit(10)
            ->get();
        $salesByDay = DB::table('sales_orders')
            ->whereDate('placed_at', '>=', $from)
            ->whereDate('placed_at', '<=', $to)
            ->whereNotIn('status', ['cancelled'])
            ->selectRaw('DATE(placed_at) as sales_date, SUM(total_amount) as revenue')
            ->groupByRaw('DATE(placed_at)')
            ->orderBy('sales_date')
            ->get();

        return view('reports.sales', [
            'from' => $from,
            'to' => $to,
            'orderCount' => (clone $orders)->count(),
            'revenue' => (float) $revenueOrders->sum('total_amount'),
            'completedCount' => (clone $orders)->where('status', 'completed')->count(),
            'pendingCount' => (clone $orders)->whereIn('status', ['pending', 'confirmed'])->count(),
            'topProducts' => $topProducts,
            'salesByDay' => $salesByDay,
        ]);
    }
}
