<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('batches', function (Blueprint $table): void {
            $table->id();
            $table->string('code')->unique();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->foreignId('invoice_item_id')->unique()->constrained()->restrictOnDelete();
            $table->string('origin');
            $table->date('harvested_at')->nullable();
            $table->date('expires_at')->nullable();
            $table->string('certification')->nullable();
            $table->decimal('quantity', 12, 3);
            $table->decimal('remaining_quantity', 12, 3);
            $table->timestamps();
            $table->index(['product_id', 'expires_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('batches');
    }
};
