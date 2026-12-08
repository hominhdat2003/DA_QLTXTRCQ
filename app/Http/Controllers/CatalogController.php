<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CatalogController extends Controller
{
    public function index(Request $request): View
    {
        $products = Product::query()
            ->where('is_active', true)
            ->withCount('batches')
            ->withSum('availableBatches as available_quantity', 'remaining_quantity')
            ->when($request->filled('q'), function ($query) use ($request): void {
                $term = '%'.$request->string('q')->trim().'%';
                $query->where(fn ($products) => $products
                    ->where('name', 'like', $term)
                    ->orWhere('sku', 'like', $term)
                    ->orWhere('category', 'like', $term));
            })
            ->when($request->filled('category'), fn ($query) => $query->where('category', (string) $request->string('category')))
            ->orderBy('name')
            ->paginate(12)
            ->withQueryString();

        return view('catalog.index', [
            'products' => $products,
            'categories' => Product::query()
                ->where('is_active', true)
                ->distinct()
                ->orderBy('category')
                ->pluck('category'),
            'query' => $request->string('q')->trim()->toString(),
            'category' => $request->string('category')->toString(),
        ]);
    }

    public function show(string $sku): View
    {
        $product = Product::query()
            ->where('sku', $sku)
            ->where('is_active', true)
            ->firstOrFail();

        $batches = $product->batches()
            ->whereNotNull('trace_code')
            ->latest()
            ->get(['code', 'trace_code', 'origin', 'harvested_at', 'expires_at']);
        $availableQuantity = (float) $product->availableBatches()->sum('remaining_quantity');
        $canPurchase = (float) $product->sale_price > 0 && $availableQuantity > 0;

        return view('catalog.show', compact('product', 'batches', 'canPurchase'));
    }
}
