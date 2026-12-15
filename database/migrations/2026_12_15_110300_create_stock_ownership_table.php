<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_ownership', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stock_id')->unique()->constrained()->cascadeOnDelete();
            $table->decimal('insiders_pct', 10, 4)->nullable();
            $table->decimal('institutions_pct', 10, 4)->nullable();
            $table->decimal('institutions_float_pct', 10, 4)->nullable();
            $table->unsignedInteger('institutions_count')->nullable();
            $table->dateTime('as_of');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_ownership');
    }
};
