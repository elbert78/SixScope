<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * 1D and 1W charts come from Yahoo 5-minute bars on request, so nothing stores intraday points any more.
     */
    public function up(): void
    {
        Schema::dropIfExists('intraday_points');
    }

    public function down(): void
    {
        Schema::create('intraday_points', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stock_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('market_index_id')->nullable()->constrained()->cascadeOnDelete();
            $table->decimal('price', 15, 2);
            $table->unsignedBigInteger('volume')->nullable();
            $table->dateTime('as_of');
            $table->unique(['stock_id', 'as_of']);
            $table->unique(['market_index_id', 'as_of']);
            $table->index('as_of');
        });
    }
};
