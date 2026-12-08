<?php

namespace App\Http\Controllers;

use App\Models\Batch;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Product;
use App\Models\Supplier;
use App\Services\BatchEventIntegrityService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class InvoiceController extends Controller
{
    public function index(Request $request): View
    {
        $invoices = Invoice::with(['supplier', 'user'])
            ->withCount('items')
            ->when($request->filled('q'), function ($query) use ($request): void {
                $term = '%'.$request->string('q')->trim().'%';
                $query->where(fn ($invoices) => $invoices
                    ->where('code', 'like', $term)
                    ->orWhereHas('supplier', fn ($supplier) => $supplier->where('name', 'like', $term)));
            })
            ->when($request->filled('status'), fn ($query) => $query->where('status', (string) $request->string('status')))
            ->latest('issued_at')
            ->paginate(12)
            ->withQueryString();

        return view('invoices.index', compact('invoices'));
    }

    public function create(): View
    {
        return view('invoices.create', [
            'suppliers' => Supplier::where('record_type', Supplier::TYPE_OPERATIONAL)->orderBy('name')->get(),
            'products' => Product::where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request, BatchEventIntegrityService $integrity): RedirectResponse
    {
        $data = $request->validate([
            'supplier_id' => [
                'required',
                'integer',
                Rule::exists('suppliers', 'id')->where('record_type', Supplier::TYPE_OPERATIONAL),
            ],
            'issued_at' => ['required', 'date', 'before_or_equal:today'],
            'receiving_location' => ['required', 'string', 'max:180'],
            'status' => ['required', 'in:paid,pending'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1', 'max:100'],
            'items.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'items.*.quantity' => ['required', 'numeric', 'decimal:0,3', 'gt:0', 'max:999999'],
            'items.*.unit_price' => ['required', 'numeric', 'decimal:0,2', 'gte:0', 'max:9999999'],
            'items.*.origin' => ['required', 'string', 'max:150'],
            'items.*.harvested_at' => ['nullable', 'date'],
            'items.*.expires_at' => ['nullable', 'date'],
            'items.*.certification' => ['nullable', 'string', 'max:100'],
        ]);

        foreach ($data['items'] as $index => $item) {
            $harvestedAt = $item['harvested_at'] ?? null;
            $expiresAt = $item['expires_at'] ?? null;
            if ($harvestedAt && Carbon::parse($harvestedAt)->gt(Carbon::parse($data['issued_at']))) {
                throw ValidationException::withMessages([
                    "items.$index.harvested_at" => 'Ngày thu hoạch không thể sau ngày tiếp nhận hóa đơn.',
                ]);
            }
            if ($harvestedAt && $expiresAt && Carbon::parse($expiresAt)->lt(Carbon::parse($harvestedAt))) {
                throw ValidationException::withMessages([
                    "items.$index.expires_at" => 'Hạn sử dụng phải sau hoặc bằng ngày thu hoạch.',
                ]);
            }
            if ($expiresAt && Carbon::parse($expiresAt)->lt(Carbon::parse($data['issued_at']))) {
                throw ValidationException::withMessages([
                    "items.$index.expires_at" => 'Lô hàng đã hết hạn trước ngày tiếp nhận.',
                ]);
            }
        }

        $invoice = DB::transaction(function () use ($data, $request, $integrity): Invoice {
            $invoice = Invoice::create([
                'code' => $this->uniqueCode(),
                'trace_code' => $this->uniqueTraceCode(),
                'supplier_id' => $data['supplier_id'],
                'user_id' => $request->user()->id,
                'issued_at' => $data['issued_at'],
                'receiving_location' => trim($data['receiving_location']),
                'status' => $data['status'],
                'notes' => $data['notes'] ?? null,
                'total_amount' => 0,
            ]);
            $total = 0;

            foreach ($data['items'] as $itemData) {
                $product = Product::findOrFail($itemData['product_id']);
                abort_unless($product->is_active, 422, 'Không thể nhập sản phẩm đã ngừng kinh doanh.');
                $quantity = (float) $itemData['quantity'];
                $unitPrice = (float) $itemData['unit_price'];
                $lineTotal = round($quantity * $unitPrice, 2);
                $item = InvoiceItem::create([
                    'invoice_id' => $invoice->id,
                    'product_id' => $product->id,
                    'quantity' => $quantity,
                    'unit_price' => $unitPrice,
                    'line_total' => $lineTotal,
                ]);
                $batch = Batch::create([
                    'code' => $this->uniqueCode('LO'),
                    'trace_code' => $this->uniqueTraceCode(),
                    'product_id' => $product->id,
                    'invoice_item_id' => $item->id,
                    'origin' => $itemData['origin'],
                    'harvested_at' => $itemData['harvested_at'] ?? null,
                    'expires_at' => $itemData['expires_at'] ?? null,
                    'certification' => $itemData['certification'] ?? null,
                    'quantity' => $quantity,
                    'remaining_quantity' => $quantity,
                ]);
                if (! empty($itemData['harvested_at'])) {
                    $integrity->record($batch, $request->user(), [
                        'event_type' => 'harvest',
                        'event_at' => $itemData['harvested_at'].' 12:00:00',
                        'location' => $itemData['origin'],
                        'details' => 'Ngày thu hoạch do nhà cung cấp khai báo khi lập hóa đơn.',
                        'reference_code' => $itemData['certification'] ?? null,
                    ]);
                }
                $integrity->record($batch, $request->user(), [
                    'event_type' => 'receiving',
                    'event_at' => $data['issued_at'].' 12:00:00',
                    'location' => trim($data['receiving_location']),
                    'details' => 'Tiếp nhận lô hàng theo hồ sơ nội bộ của cửa hàng.',
                    'reference_code' => $invoice->code,
                ]);
                $total += $lineTotal;
            }

            $invoice->update(['total_amount' => $total]);

            return $invoice;
        });

        return redirect()->route('hoa-don.show', $invoice)->with('success', 'Đã tạo hóa đơn và ghi nhận các lô hàng.');
    }

    public function show(Invoice $invoice): View
    {
        $invoice->load([
            'supplier',
            'user',
            'items.product',
            'items.batch.events.user',
            'edits.user',
        ]);

        return view('invoices.show', compact('invoice'));
    }

    public function edit(Invoice $invoice): View
    {
        $invoice->load(['supplier', 'items.product', 'items.batch']);

        return view('invoices.edit', compact('invoice'));
    }

    public function update(Request $request, Invoice $invoice): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:paid,pending'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'reason' => ['required', 'string', 'min:5', 'max:1000'],
            'items' => ['required', 'array', 'min:1', 'max:100'],
            'items.*.id' => ['required', 'integer', 'distinct', 'exists:invoice_items,id'],
            'items.*.quantity' => ['required', 'numeric', 'decimal:0,3', 'gt:0', 'max:999999'],
            'items.*.unit_price' => ['required', 'numeric', 'decimal:0,2', 'gte:0', 'max:9999999'],
        ]);

        $submittedIds = collect($data['items'])->pluck('id')->map(fn ($id): int => (int) $id)->sort()->values();
        $actualIds = $invoice->items()->pluck('id')->map(fn ($id): int => (int) $id)->sort()->values();

        if ($submittedIds->all() !== $actualIds->all()) {
            throw ValidationException::withMessages([
                'items' => 'Không được thêm hoặc xóa dòng hàng khi chỉnh sửa hóa đơn; hãy giữ nguyên các dòng để bảo toàn lịch sử truy xuất.',
            ]);
        }

        $changes = DB::transaction(function () use ($data, $request, $invoice): array {
            $lockedInvoice = Invoice::query()->lockForUpdate()->findOrFail($invoice->id);
            $items = $lockedInvoice->items()->with('batch')->orderBy('id')->lockForUpdate()->get();
            $changeLog = [];
            $total = 0;

            foreach ($items as $index => $item) {
                $input = collect($data['items'])->firstWhere('id', $item->id);
                $newQuantity = (float) $input['quantity'];
                $newUnitPrice = (float) $input['unit_price'];
                $oldQuantity = (float) $item->quantity;
                $oldUnitPrice = (float) $item->unit_price;
                $lineTotal = round($newQuantity * $newUnitPrice, 2);

                if ($item->batch) {
                    $batch = Batch::query()->lockForUpdate()->findOrFail($item->batch->id);
                    $remaining = (float) $batch->remaining_quantity + ($newQuantity - $oldQuantity);

                    if ($remaining < 0) {
                        throw ValidationException::withMessages([
                            "items.$index.quantity" => 'Không thể giảm số lượng nhập dưới mức tồn đã điều chỉnh/xuất của lô.',
                        ]);
                    }

                    if ($newQuantity !== $oldQuantity) {
                        $batch->update([
                            'quantity' => $newQuantity,
                            'remaining_quantity' => $remaining,
                        ]);
                    }
                }

                if ($newQuantity !== $oldQuantity || $newUnitPrice !== $oldUnitPrice) {
                    $changeLog['items'][] = [
                        'line_id' => $item->id,
                        'product' => $item->product_id,
                        'quantity' => ['from' => $oldQuantity, 'to' => $newQuantity],
                        'unit_price' => ['from' => $oldUnitPrice, 'to' => $newUnitPrice],
                    ];
                    $item->update([
                        'quantity' => $newQuantity,
                        'unit_price' => $newUnitPrice,
                        'line_total' => $lineTotal,
                    ]);
                }

                $total += $lineTotal;
            }

            if ($lockedInvoice->status !== $data['status']) {
                $changeLog['status'] = ['from' => $lockedInvoice->status, 'to' => $data['status']];
            }
            if ($lockedInvoice->notes !== ($data['notes'] ?? null)) {
                $changeLog['notes'] = ['from' => $lockedInvoice->notes, 'to' => $data['notes'] ?? null];
            }
            if ((float) $lockedInvoice->total_amount !== $total) {
                $changeLog['total_amount'] = ['from' => (float) $lockedInvoice->total_amount, 'to' => $total];
            }

            $lockedInvoice->update([
                'status' => $data['status'],
                'notes' => $data['notes'] ?? null,
                'total_amount' => $total,
            ]);

            if ($changeLog !== []) {
                $lockedInvoice->edits()->create([
                    'user_id' => $request->user()->id,
                    'reason' => trim($data['reason']),
                    'changes' => $changeLog,
                ]);
            }

            return $changeLog;
        });

        $message = $changes === []
            ? 'Không có thay đổi nào cần lưu.'
            : 'Đã cập nhật hóa đơn và lưu nhật ký chỉnh sửa.';

        return redirect()->route('hoa-don.show', $invoice)->with('success', $message);
    }

    public function labels(Invoice $invoice): View
    {
        $invoice->load(['supplier', 'items.product', 'items.batch']);
        $invoice->setRelation('items', $invoice->items->filter(fn (InvoiceItem $item): bool => $item->batch !== null)->values());

        return view('invoices.labels', compact('invoice'));
    }

    private function uniqueCode(string $prefix = 'HD'): string
    {
        do {
            $code = $prefix.'-'.now()->format('Ymd').'-'.Str::upper(Str::random(6));
        } while (($prefix === 'HD' ? Invoice::where('code', $code) : Batch::where('code', $code))->exists());

        return $code;
    }

    private function uniqueTraceCode(): string
    {
        do {
            $traceCode = Str::random(40);
        } while (
            Batch::where('trace_code', $traceCode)->exists()
            || Invoice::where('trace_code', $traceCode)->exists()
        );

        return $traceCode;
    }
}
