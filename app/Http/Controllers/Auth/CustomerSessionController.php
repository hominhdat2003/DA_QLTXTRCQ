<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CustomerSessionController extends Controller
{
    public function create(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route(Auth::user()->role === 'customer' ? 'customer.orders.index' : 'dashboard');
        }

        return view('auth.customer-login');
    }

    public function store(Request $request): RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route(Auth::user()->role === 'customer' ? 'customer.orders.index' : 'dashboard');
        }

        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt($credentials + ['role' => 'customer', 'is_active' => true], $request->boolean('remember'))) {
            throw ValidationException::withMessages([
                'email' => 'Thông tin đăng nhập không chính xác hoặc tài khoản đã bị khóa.',
            ]);
        }

        $request->session()->regenerate();

        return redirect()->route('customer.orders.index');
    }

    public function registrationForm(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route(Auth::user()->role === 'customer' ? 'customer.orders.index' : 'dashboard');
        }

        return view('auth.customer-register');
    }

    public function register(Request $request): RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route(Auth::user()->role === 'customer' ? 'customer.orders.index' : 'dashboard');
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'regex:/^[0-9+().\-\s]{8,30}$/'],
            'delivery_address' => ['nullable', 'string', 'min:8', 'max:500'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $customer = User::create($data + ['role' => 'customer', 'is_active' => true]);
        Auth::login($customer);
        $request->session()->regenerate();

        return redirect()->route('customer.orders.index')->with('success', 'Tạo tài khoản thành công.');
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('catalog.index');
    }
}
