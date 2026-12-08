<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CartController extends Controller
{
    public function index(Request $request): View
    {
        $cart = $request->session()->get('cart', []);
        $products = Product::query()
            ->whereIn('id', array_keys($cart))
            ->withSum('availableBatches as available_quantity', 'remaining_quantity')
            ->orderBy('name')
            ->get()
            ->keyBy('id');

        return view('sales.cart', compact('cart', 'products'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'quantity' => ['required', 'numeric', 'decimal:0,3', 'gt:0', 'max:999999'],
        ]);
        $product = Product::query()
            ->whereKey($data['product_id'])
            ->where('is_active', true)
            ->withSum('availableBatches as available_quantity', 'remaining_quantity')
            ->firstOrFail();

        if ((float) $product->sale_price <= 0 || (float) $product->available_quantity <= 0) {
            return back()->withErrors(['cart' => 'Sản phẩm hiện chưa mở bán hoặc đã tạm hết hàng.']);
        }

        $cart = $request->session()->get('cart', []);
        $cart[$product->id] = round((float) ($cart[$product->id] ?? 0) + (float) $data['quantity'], 3);
        $request->session()->put('cart', $cart);

        return redirect()->route('cart.index')->with('success', 'Đã thêm sản phẩm vào giỏ hàng.');
    }

    public function update(Request $request, int $product): RedirectResponse
    {
        $data = $request->validate([
            'quantity' => ['required', 'numeric', 'decimal:0,3', 'gt:0', 'max:999999'],
        ]);
        $cart = $request->session()->get('cart', []);
        abort_unless(array_key_exists($product, $cart), 404);
        $cart[$product] = round((float) $data['quantity'], 3);
        $request->session()->put('cart', $cart);

        return redirect()->route('cart.index')->with('success', 'Đã cập nhật giỏ hàng.');
    }

    public function destroy(Request $request, int $product): RedirectResponse
    {
        $cart = $request->session()->get('cart', []);
        unset($cart[$product]);
        $request->session()->put('cart', $cart);

        return redirect()->route('cart.index')->with('success', 'Đã xóa sản phẩm khỏi giỏ hàng.');
    }
}
