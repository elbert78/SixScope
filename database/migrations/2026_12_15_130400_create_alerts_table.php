<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('alerts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('stock_id')->constrained()->cascadeOnDelete();
            $table->string('type');
            $table->decimal('threshold', 18, 4)->nullable();
            $table->string('status')->default('armed');
            $table->dateTime('last_triggered_at')->nullable();
            $table->date('last_triggered_on')->nullable();
            $table->timestamps();
            $table->index(['status', 'type']);
            $table->index(['user_id', 'stock_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('alerts');
    }
};
