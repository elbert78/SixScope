<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('portfolio_id')->constrained()->cascadeOnDelete();
            $table->foreignId('stock_id')->constrained()->cascadeOnDelete();
            $table->string('type');
            $table->date('traded_on');
            $table->unsignedInteger('lots');
            $table->decimal('price', 15, 2);
            $table->decimal('fee', 18, 2)->nullable();
            $table->string('notes', 500)->nullable();
            $table->timestamps();
            $table->index(['portfolio_id', 'stock_id', 'traded_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
