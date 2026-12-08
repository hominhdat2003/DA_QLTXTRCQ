<?php

namespace App\Http\Controllers;

use App\Models\Batch;
use App\Models\BatchInventoryAdjustment;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InventoryAdjustmentController extends Controller
{
    public function store(Request $request, Product $product, Batch $batch): RedirectResponse
    {
        abort_unless($batch->product_id === $product->id, 404);

        $data = $request->validate([
            'direction' => ['required', 'in:increase,decrease'],
            'quantity' => ['required', 'numeric', 'decimal:0,3', 'gt:0', 'max:999999'],
            'reason' => ['required', 'string', 'min:5', 'max:1000'],
        ]);

        DB::transaction(function () use ($data, $request, $batch): void {
            $lockedBatch = Batch::query()->lockForUpdate()->findOrFail($batch->id);
            $quantity = (float) $data['quantity'];
            $delta = $data['direction'] === 'increase' ? $quantity : -$quantity;
            $remaining = (float) $lockedBatch->remaining_quantity + $delta;

            if ($remaining < 0) {
                throw ValidationException::withMessages([
                    'quantity' => 'Không thể giảm tồn kho nhiều hơn số lượng hiện có của lô.',
                ]);
            }

            $lockedBatch->update(['remaining_quantity' => $remaining]);
            BatchInventoryAdjustment::create([
                'batch_id' => $lockedBatch->id,
                'user_id' => $request->user()->id,
                'quantity_delta' => $delta,
                'reason' => trim($data['reason']),
            ]);
        });

        return redirect()->route('san-pham.show', $product)
            ->with('success', 'Đã điều chỉnh tồn kho; hệ thống lưu lại người thao tác và lý do.');
    }
}
