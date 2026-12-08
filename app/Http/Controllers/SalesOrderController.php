<?php

namespace App\Http\Controllers;

use App\Models\Batch;
use App\Models\SalesOrder;
use App\Services\BatchEventIntegrityService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SalesOrderController extends Controller
{
    public function index(Request $request): View
    {
        $orders = SalesOrder::query()
            ->with('invoice')
            ->withCount('items')
            ->when($request->filled('q'), function ($query) use ($request): void {
                $term = '%'.$request->string('q')->trim().'%';
                $query->where(fn ($orders) => $orders
                    ->where('order_number', 'like', $term)
                    ->orWhere('customer_name', 'like', $term)
                    ->orWhereHas('invoice', fn ($invoices) => $invoices->where('invoice_number', 'like', $term)));
            })
            ->when($request->filled('status'), fn ($query) => $query->where('status', (string) $request->string('status')))
            ->latest('placed_at')
            ->paginate(15)
            ->withQueryString();

        return view('sales.admin-index', compact('orders'));
    }

    public function show(SalesOrder $salesOrder): View
    {
        $salesOrder->load([
            'invoice',
            'items.product',
            'items.allocations.batch.invoiceItem.invoice.supplier',
            'statusHistory.user',
        ]);

        return view('sales.admin-show', ['order' => $salesOrder]);
    }

    public function update(
        Request $request,
        SalesOrder $salesOrder,
        BatchEventIntegrityService $integrity,
    ): RedirectResponse {
        $data = $request->validate([
            'status' => ['required', 'in:confirmed,completed,cancelled'],
            'reason' => ['required', 'string', 'min:5', 'max:500'],
        ]);

        DB::transaction(function () use ($data, $request, $salesOrder, $integrity): void {
            $order = SalesOrder::query()->lockForUpdate()->findOrFail($salesOrder->id);
            $allowed = match ($order->status) {
                'pending' => ['confirmed', 'cancelled'],
                'confirmed' => ['completed', 'cancelled'],
                default => [],
            };

            if (! in_array($data['status'], $allowed, true)) {
                throw ValidationException::withMessages([
                    'status' => 'Trạng thái đơn hàng không thể chuyển theo thao tác này.',
                ]);
            }

            if ($data['status'] === 'cancelled') {
                $allocations = $order->items()->with('allocations')->get()->flatMap(fn ($item) => $item->allocations);
                foreach ($allocations as $allocation) {
                    $batch = Batch::query()->lockForUpdate()->findOrFail($allocation->batch_id);
                    $batch->update([
                        'remaining_quantity' => round((float) $batch->remaining_quantity + (float) $allocation->quantity, 3),
                    ]);
                }
            }

            if ($data['status'] === 'completed') {
                $allocations = $order->items()
                    ->with(['allocations.batch'])
                    ->get()
                    ->flatMap(fn ($item) => $item->allocations);
                foreach ($allocations->unique('batch_id') as $allocation) {
                    $integrity->record($allocation->batch, $request->user(), [
                        'event_type' => 'dispatch',
                        'event_at' => now()->toDateTimeString(),
                        'details' => 'Lô hàng được ghi nhận hoàn tất trong đơn bán '.$order->order_number.'.',
                        'reference_code' => $order->invoice->invoice_number,
                    ]);
                }
            }

            $previous = $order->status;
            $order->update(['status' => $data['status']]);
            $order->statusHistory()->create([
                'user_id' => $request->user()->id,
                'from_status' => $previous,
                'to_status' => $data['status'],
                'reason' => trim($data['reason']),
            ]);
        });

        return redirect()->route('don-hang-quan-tri.show', $salesOrder)
            ->with('success', 'Đã cập nhật trạng thái và ghi lịch sử đơn hàng.');
    }
}
