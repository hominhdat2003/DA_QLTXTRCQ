<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            $table->decimal('sale_price', 12, 2)->default(0)->after('unit');
        });

        Schema::create('sales_orders', function (Blueprint $table): void {
            $table->id();
            $table->string('order_number')->unique();
            $table->string('trace_code', 64)->unique();
            $table->string('customer_name');
            $table->string('customer_phone', 30);
            $table->text('delivery_address');
            $table->string('status')->default('pending');
            $table->decimal('total_amount', 18, 2)->default(0);
            $table->timestamp('placed_at');
            $table->timestamps();
            $table->index(['status', 'placed_at']);
        });

        Schema::create('sales_order_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('sales_order_id')->constrained()->restrictOnDelete();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->decimal('quantity', 12, 3);
            $table->decimal('unit_price', 12, 2);
            $table->decimal('line_total', 18, 2);
            $table->timestamps();
            $table->index(['sales_order_id', 'product_id']);
        });

        Schema::create('sales_order_batch_allocations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('sales_order_item_id')->constrained()->restrictOnDelete();
            $table->foreignId('batch_id')->constrained()->restrictOnDelete();
            $table->decimal('quantity', 12, 3);
            $table->timestamps();
            $table->unique(['sales_order_item_id', 'batch_id']);
            $table->index('batch_id');
        });

        Schema::create('sales_invoices', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('sales_order_id')->unique()->constrained()->restrictOnDelete();
            $table->string('invoice_number')->unique();
            $table->string('trace_code', 64)->unique();
            $table->decimal('total_amount', 18, 2);
            $table->timestamp('issued_at');
            $table->timestamps();
        });

        Schema::create('sales_order_status_histories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('sales_order_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('from_status')->nullable();
            $table->string('to_status');
            $table->text('reason')->nullable();
            $table->timestamps();
            $table->index(['sales_order_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sales_order_status_histories');
        Schema::dropIfExists('sales_invoices');
        Schema::dropIfExists('sales_order_batch_allocations');
        Schema::dropIfExists('sales_order_items');
        Schema::dropIfExists('sales_orders');

        Schema::table('products', function (Blueprint $table): void {
            $table->dropColumn('sale_price');
        });
    }
};
