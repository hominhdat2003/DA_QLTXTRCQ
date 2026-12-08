<?php

namespace Tests\Feature;

use App\Models\Batch;
use App\Models\BatchEvent;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TraceabilityChatbotTest extends TestCase
{
    use RefreshDatabase;

    public function test_chatbot_answers_a_natural_language_origin_question_using_public_records(): void
    {
        $user = User::factory()->create();
        $supplier = Supplier::create([
            'name' => 'Hợp tác xã Đà Lạt',
            'notes' => 'Thông tin nội bộ không công khai',
        ]);
        $product = Product::create([
            'sku' => 'CHAT-001',
            'name' => 'Cà chua bi',
            'category' => 'Rau củ',
            'unit' => 'kg',
            'is_active' => true,
        ]);
        $invoice = Invoice::create([
            'code' => 'CHAT-INVOICE-001',
            'supplier_id' => $supplier->id,
            'user_id' => $user->id,
            'issued_at' => '2026-11-01',
            'status' => 'paid',
            'total_amount' => 987654,
        ]);
        $item = InvoiceItem::create([
            'invoice_id' => $invoice->id,
            'product_id' => $product->id,
            'quantity' => 5,
            'unit_price' => 100,
            'line_total' => 500,
        ]);
        $batch = Batch::create([
            'code' => 'CHAT-BATCH-001',
            'trace_code' => 'CHAT-TRACE-001',
            'product_id' => $product->id,
            'invoice_item_id' => $item->id,
            'origin' => 'Đơn Dương, Lâm Đồng',
            'harvested_at' => '2026-10-28',
            'expires_at' => '2026-11-05',
            'certification' => 'VietGAP',
            'quantity' => 5,
            'remaining_quantity' => 5,
        ]);
        BatchEvent::create([
            'batch_id' => $batch->id,
            'user_id' => $user->id,
            'event_type' => 'other',
            'event_at' => '2026-11-01 10:00:00',
            'details' => 'Ghi chú nội bộ không được chia sẻ',
            'is_public' => false,
            'event_hash' => str_repeat('a', 64),
        ]);
        BatchEvent::create([
            'batch_id' => $batch->id,
            'user_id' => $user->id,
            'event_type' => 'harvest',
            'event_at' => '2026-10-28 08:00:00',
            'location' => 'Đơn Dương, Lâm Đồng',
            'details' => 'Thu hoạch và đóng thùng',
            'is_public' => true,
            'event_hash' => str_repeat('b', 64),
        ]);

        $this->postJson(route('traceability.chatbot'), [
            'question' => 'Cà chua bi trồng ở đâu?',
        ])->assertOk()
            ->assertJsonPath('answer', "Thông tin nguồn gốc của Cà chua bi:\nLô CHAT-BATCH-001: vùng trồng Đơn Dương, Lâm Đồng; nhà cung cấp Hợp tác xã Đà Lạt.")
            ->assertDontSee('Ghi chú nội bộ')
            ->assertDontSee('987654');

        $this->postJson(route('traceability.chatbot'), [
            'question' => 'Cà chua bi có hành trình thế nào?',
        ])->assertOk()
            ->assertJsonPath(
                'answer',
                "Các mốc hành trình công khai của Cà chua bi:\nLô CHAT-BATCH-001:\n- Thu hoạch · 28/10/2026 08:00 · Đơn Dương, Lâm Đồng · Thu hoạch và đóng thùng",
            )
            ->assertDontSee('Ghi chú nội bộ');
    }

    public function test_chatbot_requests_a_product_name_when_it_cannot_identify_one(): void
    {
        $this->postJson(route('traceability.chatbot'), [
            'question' => 'Tôi muốn biết nguồn gốc sản phẩm',
        ])->assertOk()
            ->assertJsonPath('answer', 'Tôi chưa nhận diện được sản phẩm. Vui lòng nhập tên sản phẩm hoặc mã SKU, ví dụ: “Cà chua bi trồng ở đâu?” hoặc “NSX-001”.');
    }

    public function test_chatbot_validates_question_length(): void
    {
        $this->postJson(route('traceability.chatbot'), [
            'question' => str_repeat('x', 501),
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('question');
    }
}
