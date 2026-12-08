<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\SalesInvoice;
use App\Models\SalesOrder;
use App\Models\SalesOrderBatchAllocation;
use App\Models\SalesOrderItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    public function create(Request $request): View|RedirectResponse
    {
        $cart = $request->session()->get('cart', []);
        if ($cart === []) {
            return redirect()->route('catalog.index')->with('error', 'Giỏ hàng đang trống.');
        }

        $products = Product::query()->whereIn('id', array_keys($cart))->get()->keyBy('id');

        return view('sales.checkout', compact('cart', 'products'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'customer_name' => ['required', 'string', 'min:2', 'max:120'],
            'customer_phone' => ['required', 'string', 'regex:/^[0-9+().\-\s]{8,30}$/'],
            'delivery_address' => ['required', 'string', 'min:8', 'max:500'],
        ]);
        $cart = $request->session()->get('cart', []);

        if ($cart === []) {
            return redirect()->route('catalog.index')->with('error', 'Giỏ hàng đang trống.');
        }

        ksort($cart);
        $customer = $request->user();
        $invoice = DB::transaction(function () use ($cart, $data, $customer): SalesInvoice {
            $products = [];
            foreach ($cart as $productId => $quantity) {
                if (! is_numeric($productId) || ! is_numeric($quantity) || (float) $quantity <= 0) {
                    throw ValidationException::withMessages(['cart' => 'Giỏ hàng không hợp lệ. Vui lòng kiểm tra lại sản phẩm.']);
                }

                $product = Product::query()->lockForUpdate()->find((int) $productId);
                if (! $product || ! $product->is_active || (float) $product->sale_price <= 0) {
                    throw ValidationException::withMessages(['cart' => 'Một sản phẩm trong giỏ đã ngừng bán. Vui lòng cập nhật giỏ hàng.']);
                }
                $products[$product->id] = [$product, round((float) $quantity, 3)];
            }

            $order = SalesOrder::create([
                'order_number' => $this->uniqueOrderNumber(),
                'trace_code' => Str::random(48),
                'customer_id' => $customer->id,
                'customer_name' => trim($data['customer_name']),
                'customer_phone' => trim($data['customer_phone']),
                'delivery_address' => trim($data['delivery_address']),
                'status' => 'pending',
                'total_amount' => 0,
                'placed_at' => now(),
            ]);

            $total = 0;
            foreach ($products as [$product, $quantity]) {
                $unitPrice = round((float) $product->sale_price, 2);
                $lineTotal = round($quantity * $unitPrice, 2);
                $item = SalesOrderItem::create([
                    'sales_order_id' => $order->id,
                    'product_id' => $product->id,
                    'quantity' => $quantity,
                    'unit_price' => $unitPrice,
                    'line_total' => $lineTotal,
                ]);

                $unallocated = $quantity;
                $batches = $product->availableBatches()
                    ->orderByRaw('expires_at IS NULL')
                    ->orderBy('expires_at')
                    ->orderBy('created_at')
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get();

                foreach ($batches as $batch) {
                    $remaining = (float) $batch->remaining_quantity;
                    if ($remaining <= 0) {
                        continue;
                    }

                    $allocated = min($remaining, $unallocated);
                    $batch->update(['remaining_quantity' => round($remaining - $allocated, 3)]);
                    SalesOrderBatchAllocation::create([
                        'sales_order_item_id' => $item->id,
                        'batch_id' => $batch->id,
                        'quantity' => $allocated,
                    ]);
                    $unallocated = round($unallocated - $allocated, 3);
                    if ($unallocated <= 0) {
                        break;
                    }
                }

                if ($unallocated > 0) {
                    throw ValidationException::withMessages([
                        'cart' => "Sản phẩm {$product->name} không còn đủ hàng. Giỏ hàng chưa được đặt; vui lòng cập nhật số lượng.",
                    ]);
                }

                $total += $lineTotal;
            }

            $total = round($total, 2);
            $order->update(['total_amount' => $total]);
            $invoice = SalesInvoice::create([
                'sales_order_id' => $order->id,
                'invoice_number' => $this->uniqueInvoiceNumber(),
                'trace_code' => $order->trace_code,
                'total_amount' => $total,
                'issued_at' => now(),
            ]);
            $order->statusHistory()->create([
                'user_id' => $customer->id,
                'from_status' => null,
                'to_status' => 'pending',
                'reason' => 'Khách gửi đơn đặt hàng trên website.',
            ]);

            return $invoice;
        });

        $request->session()->forget('cart');

        return redirect()->route('sales-trace.show', $invoice->trace_code)
            ->with('success', 'Đặt hàng thành công. Lưu liên kết hoặc mã QR để xem hóa đơn và truy xuất đơn hàng.');
    }

    private function uniqueOrderNumber(): string
    {
        do {
            $number = 'DH-'.now()->format('Ymd').'-'.Str::upper(Str::random(6));
        } while (SalesOrder::where('order_number', $number)->exists());

        return $number;
    }

    private function uniqueInvoiceNumber(): string
    {
        do {
            $number = 'BH-'.now()->format('Ymd').'-'.Str::upper(Str::random(6));
        } while (SalesInvoice::where('invoice_number', $number)->exists());

        return $number;
    }
}
