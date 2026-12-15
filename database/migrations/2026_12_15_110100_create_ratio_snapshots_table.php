<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ratio_snapshots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stock_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->decimal('price', 15, 2)->nullable();
            $table->decimal('pe', 14, 4)->nullable();
            $table->decimal('pbv', 14, 4)->nullable();
            $table->decimal('ps', 14, 4)->nullable();
            $table->decimal('roe', 14, 4)->nullable();
            $table->decimal('dividend_yield', 14, 4)->nullable();
            $table->decimal('ev_ebitda', 14, 4)->nullable();
            $table->decimal('earnings_yield', 14, 4)->nullable();
            $table->decimal('eps', 18, 4)->nullable();
            $table->decimal('bvps', 18, 4)->nullable();
            $table->unique(['stock_id', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ratio_snapshots');
    }
};
