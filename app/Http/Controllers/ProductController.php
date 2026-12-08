<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Product;
use App\Models\ProductCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        $products = Product::query()
            ->withSum('batches as stock_on_hand', 'remaining_quantity')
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

        return view('products.index', [
            'products' => $products,
            'categories' => ProductCategory::query()->orderBy('name')->pluck('name'),
        ]);
    }

    public function show(Product $product): View
    {
        $product->load([
            'batches.invoiceItem.invoice.supplier',
            'batches.inventoryAdjustments.user',
        ]);
        $invoices = Invoice::query()
            ->whereHas('items', fn ($items) => $items->where('product_id', $product->id))
            ->with([
                'supplier',
                'user',
                'items' => fn ($items) => $items->where('product_id', $product->id)->with('batch'),
            ])
            ->latest('issued_at')
            ->get();

        return view('products.show', compact('product', 'invoices'));
    }

    public function create(): View
    {
        return view('products.create', [
            'product' => new Product,
            'categories' => ProductCategory::query()->orderBy('name')->pluck('name'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'sku' => ['required', 'string', 'max:50', 'unique:products,sku'],
            'name' => ['required', 'string', 'max:150'],
            'category' => ['required', 'string', 'max:80', 'exists:product_categories,name'],
            'unit' => ['required', 'string', 'max:20'],
            'sale_price' => ['required', 'numeric', 'decimal:0,2', 'gte:0', 'max:999999999'],
            'description' => ['nullable', 'string', 'max:2000'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'is_active' => ['nullable', 'boolean'],
        ]);
        $data['image_path'] = $request->file('image')?->store('products', 'public');
        $data['is_active'] = $request->boolean('is_active');
        Product::create($data);

        return redirect()->route('san-pham.index')->with('success', 'Đã thêm sản phẩm.');
    }

    public function edit(Product $product): View
    {
        return view('products.edit', [
            'product' => $product,
            'categories' => ProductCategory::query()->orderBy('name')->pluck('name'),
        ]);
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $data = $request->validate([
            'sku' => ['required', 'string', 'max:50', Rule::unique('products', 'sku')->ignore($product->id)],
            'name' => ['required', 'string', 'max:150'],
            'category' => ['required', 'string', 'max:80', 'exists:product_categories,name'],
            'unit' => ['required', 'string', 'max:20'],
            'sale_price' => ['required', 'numeric', 'decimal:0,2', 'gte:0', 'max:999999999'],
            'description' => ['nullable', 'string', 'max:2000'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'remove_image' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
        ]);
        $oldImagePath = $product->image_path;
        if ($request->hasFile('image')) {
            $data['image_path'] = $request->file('image')->store('products', 'public');
        } elseif ($request->boolean('remove_image')) {
            $data['image_path'] = null;
        }
        $data['is_active'] = $request->boolean('is_active');
        $product->update($data);
        if ($oldImagePath && $product->image_path !== $oldImagePath) {
            Storage::disk('public')->delete($oldImagePath);
        }

        return redirect()->route('san-pham.index')->with('success', 'Đã cập nhật sản phẩm.');
    }

    public function destroy(Product $product): RedirectResponse
    {
        abort_unless(auth()->user()->isAdmin(), 403);
        abort_if(
            $product->batches()->exists()
                || $product->invoiceItems()->exists()
                || $product->salesOrderItems()->exists(),
            422,
            'Sản phẩm đã phát sinh giao dịch; hãy ngừng kinh doanh thay vì xóa.',
        );
        $product->delete();

        return redirect()->route('san-pham.index')->with('success', 'Đã xóa sản phẩm.');
    }
}
