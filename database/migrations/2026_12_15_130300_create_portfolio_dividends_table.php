<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('portfolio_dividends', function (Blueprint $table) {
            $table->id();
            $table->foreignId('portfolio_id')->constrained()->cascadeOnDelete();
            $table->foreignId('stock_id')->constrained()->cascadeOnDelete();
            $table->date('ex_date');
            $table->unsignedBigInteger('shares');
            $table->decimal('amount_per_share', 18, 6);
            $table->decimal('gross', 20, 2);
            $table->decimal('tax', 20, 2);
            $table->decimal('net', 20, 2);
            $table->string('status')->default('expected');
            $table->timestamps();
            // A soft-deleted row keeps the key, so a deleted Expected Dividend is not re-created by the next sync.
            $table->softDeletes();
            $table->unique(['portfolio_id', 'stock_id', 'ex_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('portfolio_dividends');
    }
};
