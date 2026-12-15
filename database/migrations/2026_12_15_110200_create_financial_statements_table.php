<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('financial_statements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stock_id')->constrained()->cascadeOnDelete();
            $table->string('statement');
            $table->string('period');
            $table->date('period_end');
            $table->string('line_item');
            $table->decimal('value', 24, 2);
            $table->timestamps();
            $table->unique(['stock_id', 'statement', 'period', 'period_end', 'line_item'], 'financial_statements_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('financial_statements');
    }
};
