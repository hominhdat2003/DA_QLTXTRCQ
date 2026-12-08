<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\CustomerSessionController;
use App\Http\Controllers\BatchEventController;
use App\Http\Controllers\BatchQrController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\CustomerManagementController;
use App\Http\Controllers\CustomerOrderController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InventoryAdjustmentController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\ProductCategoryController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\SalesInvoicePdfController;
use App\Http\Controllers\SalesOrderController;
use App\Http\Controllers\SalesReportController;
use App\Http\Controllers\SalesTraceabilityController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\TraceabilityController;
use App\Http\Controllers\TraceabilityChatbotController;
use Illuminate\Support\Facades\Route;

Route::resourceVerbs([
    'create' => 'tao-moi',
    'edit' => 'chinh-sua',
]);

Route::get('/', fn () => auth()->check()
    ? redirect()->route(auth()->user()->role === 'customer' ? 'customer.orders.index' : 'dashboard')
    : redirect()->route('catalog.index'));
Route::get('/cua-hang', [CatalogController::class, 'index'])->name('catalog.index');
Route::get('/cua-hang/{sku}', [CatalogController::class, 'show'])->name('catalog.show');
Route::get('/gio-hang', [CartController::class, 'index'])->name('cart.index');
Route::post('/gio-hang', [CartController::class, 'store'])->middleware('throttle:30,1')->name('cart.store');
Route::put('/gio-hang/{product}', [CartController::class, 'update'])->whereNumber('product')->name('cart.update');
Route::delete('/gio-hang/{product}', [CartController::class, 'destroy'])->whereNumber('product')->name('cart.destroy');
Route::get('/don-hang/{traceCode}', [SalesTraceabilityController::class, 'show'])
    ->middleware('throttle:30,1')
    ->name('sales-trace.show');
Route::get('/tem-hoa-don-ban/{traceCode}/qr.svg', [BatchQrController::class, 'showSalesInvoice'])
    ->middleware('throttle:60,1')
    ->name('sales.invoice-qr');

Route::redirect('/dang-nhap', '/quan-tri/dang-nhap')->name('legacy.login');
Route::post('/dang-nhap', [AuthenticatedSessionController::class, 'store'])
    ->middleware(['guest', 'throttle:5,1']);

Route::middleware('guest')->group(function (): void {
    Route::get('/quan-tri/dang-nhap', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/quan-tri/dang-nhap', [AuthenticatedSessionController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('login.store');
});

Route::get('/khach-hang/dang-nhap', [CustomerSessionController::class, 'create'])->name('customer.login');
Route::post('/khach-hang/dang-nhap', [CustomerSessionController::class, 'store'])
    ->middleware('throttle:5,1')
    ->name('customer.login.store');
Route::get('/khach-hang/dang-ky', [CustomerSessionController::class, 'registrationForm'])->name('customer.register');
Route::post('/khach-hang/dang-ky', [CustomerSessionController::class, 'register'])
    ->middleware('throttle:5,1')
    ->name('customer.register.store');
Route::post('/khach-hang/dang-xuat', [CustomerSessionController::class, 'destroy'])
    ->middleware('auth')
    ->name('customer.logout');

Route::post('/quan-tri/dang-xuat', [AuthenticatedSessionController::class, 'destroy'])
    ->middleware(['auth', 'role:staff,admin'])
    ->name('logout');
Route::post('/dang-xuat', [AuthenticatedSessionController::class, 'destroy'])
    ->middleware(['auth', 'role:staff,admin']);

Route::get('/truy-xuat/{code?}', [TraceabilityController::class, 'show'])
    ->middleware('throttle:30,1')
    ->name('traceability.show');
Route::post('/tro-ly-truy-xuat', TraceabilityChatbotController::class)
    ->middleware('throttle:20,1')
    ->name('traceability.chatbot');
Route::get('/tem-truy-xuat/{traceCode}/qr.svg', [BatchQrController::class, 'show'])
    ->middleware('throttle:60,1')
    ->name('traceability.qr');
Route::get('/tem-hoa-don/{traceCode}/qr.svg', [BatchQrController::class, 'showInvoice'])
    ->middleware('throttle:60,1')
    ->name('traceability.invoice-qr');
Route::get('/tem-san-pham/{sku}/qr.svg', [BatchQrController::class, 'showProduct'])
    ->middleware('throttle:60,1')
    ->name('traceability.product-qr');

Route::middleware(['auth', 'role:staff,admin'])->group(function (): void {
    Route::get('/tong-quan', DashboardController::class)->name('dashboard');
    Route::get('/quan-ly-don-hang', [SalesOrderController::class, 'index'])->name('don-hang-quan-tri.index');
    Route::get('/quan-ly-don-hang/{salesOrder}', [SalesOrderController::class, 'show'])->name('don-hang-quan-tri.show');
    Route::put('/quan-ly-don-hang/{salesOrder}', [SalesOrderController::class, 'update'])->name('don-hang-quan-tri.update');
    Route::get('/quan-ly-don-hang/{salesOrder}/hoa-don.pdf', [SalesInvoicePdfController::class, 'download'])
        ->name('don-hang-quan-tri.pdf');
    Route::resource('san-pham', ProductController::class)
        ->parameters(['san-pham' => 'product'])
        ->except(['destroy']);
    Route::post('/san-pham/{product}/lo-hang/{batch}/dieu-chinh-ton', [InventoryAdjustmentController::class, 'store'])
        ->name('san-pham.inventory-adjustments.store');
    Route::delete('/san-pham/{product}', [ProductController::class, 'destroy'])
        ->middleware('role:admin')
        ->name('san-pham.destroy');
    Route::get('/nha-cung-cap', [SupplierController::class, 'index'])->name('nha-cung-cap.index');
    Route::middleware('role:admin')->group(function (): void {
        Route::get('/quan-ly-khach-hang', [CustomerManagementController::class, 'index'])->name('khach-hang-quan-tri.index');
        Route::get('/quan-ly-khach-hang/{customer}', [CustomerManagementController::class, 'show'])->name('khach-hang-quan-tri.show');
        Route::patch('/quan-ly-khach-hang/{customer}/trang-thai', [CustomerManagementController::class, 'toggleStatus'])->name('khach-hang-quan-tri.status');
        Route::get('/quan-ly-danh-muc', [ProductCategoryController::class, 'index'])->name('danh-muc.index');
        Route::post('/quan-ly-danh-muc', [ProductCategoryController::class, 'store'])->name('danh-muc.store');
        Route::put('/quan-ly-danh-muc/{category}', [ProductCategoryController::class, 'update'])->name('danh-muc.update');
        Route::delete('/quan-ly-danh-muc/{category}', [ProductCategoryController::class, 'destroy'])->name('danh-muc.destroy');
        Route::get('/bao-cao-ban-hang', SalesReportController::class)->name('bao-cao-ban-hang');
        Route::get('/nha-cung-cap/tao-moi', [SupplierController::class, 'create'])->name('nha-cung-cap.create');
        Route::post('/nha-cung-cap', [SupplierController::class, 'store'])->name('nha-cung-cap.store');
        Route::get('/nha-cung-cap/{supplier}/chinh-sua', [SupplierController::class, 'edit'])->name('nha-cung-cap.edit');
        Route::put('/nha-cung-cap/{supplier}', [SupplierController::class, 'update'])->name('nha-cung-cap.update');
    });
    Route::resource('hoa-don', InvoiceController::class)
        ->parameters(['hoa-don' => 'invoice'])
        ->only(['index', 'create', 'store', 'show', 'edit', 'update']);
    Route::get('/hoa-don/{invoice}/tem-lo', [InvoiceController::class, 'labels'])->name('hoa-don.labels');
    Route::post('/lo-hang/{batch}/nhat-ky', [BatchEventController::class, 'store'])->name('lo-hang.events.store');
});

Route::middleware('customer')->group(function (): void {
    Route::get('/thanh-toan', [CheckoutController::class, 'create'])->name('checkout.create');
    Route::post('/thanh-toan', [CheckoutController::class, 'store'])->middleware('throttle:5,1')->name('checkout.store');
    Route::get('/tai-khoan/don-hang', [CustomerOrderController::class, 'index'])->name('customer.orders.index');
    Route::get('/tai-khoan/don-hang/{salesOrder}', [CustomerOrderController::class, 'show'])->name('customer.orders.show');
    Route::get('/tai-khoan/don-hang/{salesOrder}/hoa-don.pdf', [SalesInvoicePdfController::class, 'downloadForCustomer'])
        ->name('customer.orders.pdf');
});
