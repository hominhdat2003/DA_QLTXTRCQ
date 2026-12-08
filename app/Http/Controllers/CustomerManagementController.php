<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CustomerManagementController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'status' => ['nullable', 'in:active,inactive'],
        ]);
        $customers = User::query()
            ->where('role', 'customer')
            ->withCount('salesOrders')
            ->when(isset($filters['q']), function ($query) use ($filters): void {
                $term = '%'.trim($filters['q']).'%';
                $query->where(fn ($users) => $users
                    ->where('name', 'like', $term)
                    ->orWhere('email', 'like', $term)
                    ->orWhere('phone', 'like', $term));
            })
            ->when(isset($filters['status']), fn ($query) => $query->where('is_active', $filters['status'] === 'active'))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('customers.admin-index', compact('customers'));
    }

    public function show(User $customer): View
    {
        abort_unless($customer->role === 'customer', 404);
        $customer->loadCount('salesOrders');
        $orders = $customer->salesOrders()->with('invoice')->latest('placed_at')->paginate(10);

        return view('customers.admin-show', compact('customer', 'orders'));
    }

    public function toggleStatus(User $customer): RedirectResponse
    {
        abort_unless($customer->role === 'customer', 404);
        $customer->update(['is_active' => ! $customer->is_active]);

        return redirect()->route('khach-hang-quan-tri.show', $customer)
            ->with('success', $customer->is_active ? 'Đã mở lại tài khoản khách hàng.' : 'Đã khóa tài khoản khách hàng.');
    }
}
