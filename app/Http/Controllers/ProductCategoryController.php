<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ProductCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProductCategoryController extends Controller
{
    public function index(): View
    {
        $categories = ProductCategory::query()
            ->withCount(['products'])
            ->orderBy('name')
            ->paginate(20);

        return view('categories.index', compact('categories'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80', 'unique:product_categories,name'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);
        ProductCategory::create($data);

        return redirect()->route('danh-muc.index')->with('success', 'Đã thêm danh mục.');
    }

    public function update(Request $request, ProductCategory $category): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80', Rule::unique('product_categories', 'name')->ignore($category->id)],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($category, $data): void {
            Product::query()->where('category', $category->name)->update(['category' => $data['name']]);
            $category->update($data);
        });

        return redirect()->route('danh-muc.index')->with('success', 'Đã cập nhật danh mục và sản phẩm liên quan.');
    }

    public function destroy(ProductCategory $category): RedirectResponse
    {
        abort_if(Product::query()->where('category', $category->name)->exists(), 422,
            'Danh mục đang được sản phẩm sử dụng; hãy chuyển sản phẩm sang danh mục khác trước.');
        $category->delete();

        return redirect()->route('danh-muc.index')->with('success', 'Đã xóa danh mục.');
    }
}
