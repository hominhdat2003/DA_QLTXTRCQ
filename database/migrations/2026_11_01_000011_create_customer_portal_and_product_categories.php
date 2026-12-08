<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('phone', 30)->nullable();
            $table->text('delivery_address')->nullable();
            $table->boolean('is_active')->default(true);
        });

        Schema::table('sales_orders', function (Blueprint $table): void {
            $table->foreignId('customer_id')->nullable()->after('trace_code')
                ->constrained('users')->nullOnDelete();
            $table->index(['customer_id', 'placed_at']);
        });

        Schema::create('product_categories', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 80)->unique();
            $table->text('description')->nullable();
            $table->timestamps();
        });

        $now = now();
        $categories = DB::table('products')
            ->whereNotNull('category')
            ->distinct()
            ->pluck('category')
            ->map(fn (string $name): string => trim($name))
            ->filter()
            ->unique()
            ->map(fn (string $name): array => [
                'name' => $name,
                'created_at' => $now,
                'updated_at' => $now,
            ])
            ->values()
            ->all();

        if ($categories !== []) {
            DB::table('product_categories')->insert($categories);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('product_categories');

        Schema::table('sales_orders', function (Blueprint $table): void {
            $table->dropIndex(['customer_id', 'placed_at']);
            $table->dropConstrainedForeignId('customer_id');
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn(['phone', 'delivery_address', 'is_active']);
        });
    }
};
