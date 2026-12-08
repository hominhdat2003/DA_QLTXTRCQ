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
        Schema::table('invoices', function (Blueprint $table): void {
            $table->string('trace_code', 64)->nullable()->unique();
        });

        DB::table('invoices')->whereNull('trace_code')->orderBy('id')->eachById(function (object $invoice): void {
            do {
                $traceCode = Str::random(40);
            } while (
                DB::table('invoices')->where('trace_code', $traceCode)->exists()
                || DB::table('batches')->where('trace_code', $traceCode)->exists()
            );

            DB::table('invoices')->where('id', $invoice->id)->update([
                'trace_code' => $traceCode,
            ]);
        });
    }

    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table): void {
            $table->dropUnique(['trace_code']);
            $table->dropColumn('trace_code');
        });
    }
};
