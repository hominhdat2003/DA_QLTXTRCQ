<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('batches', function (Blueprint $table): void {
            $table->string('trace_code', 64)->nullable()->unique();
            $table->string('event_chain_head', 64)->nullable();
        });

        Schema::table('invoices', function (Blueprint $table): void {
            $table->string('receiving_location')->default('Kho tiếp nhận');
        });

        DB::table('batches')->whereNull('trace_code')->orderBy('id')->eachById(function (object $batch): void {
            DB::table('batches')->where('id', $batch->id)->update([
                'trace_code' => Str::random(40),
            ]);
        });

        Schema::create('batch_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('batch_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('event_type', 40);
            $table->dateTime('event_at');
            $table->string('location', 180)->nullable();
            $table->text('details');
            $table->string('reference_code', 120)->nullable();
            $table->boolean('is_public')->default(true);
            $table->string('previous_hash', 64)->nullable();
            $table->string('event_hash', 64);
            $table->timestamps();
            $table->index(['batch_id', 'id']);
            $table->index(['batch_id', 'is_public', 'event_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('batch_events');

        Schema::table('invoices', function (Blueprint $table): void {
            $table->dropColumn('receiving_location');
        });

        Schema::table('batches', function (Blueprint $table): void {
            $table->dropUnique(['trace_code']);
            $table->dropColumn(['trace_code', 'event_chain_head']);
        });
    }
};
