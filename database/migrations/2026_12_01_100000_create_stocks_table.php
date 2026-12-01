<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stocks', function (Blueprint $table) {
            $table->id();
            $table->string('ticker')->unique();
            $table->string('name');
            $table->string('sector')->nullable();
            $table->text('description')->nullable();
            $table->decimal('price', 15, 2)->nullable();
            $table->decimal('previous_close', 15, 2)->nullable();
            $table->decimal('market_cap', 20, 0)->nullable();
            $table->decimal('pe_ratio', 10, 2)->nullable();
            $table->decimal('dividend_yield', 8, 4)->nullable();
            $table->decimal('revenue_growth', 8, 4)->nullable();
            $table->date('data_date')->nullable();
            $table->timestamps();
        });

        Schema::create('stock_prices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stock_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->decimal('close', 15, 2);
            $table->unique(['stock_id', 'date']);
        });

        Schema::create('market_indices', function (Blueprint $table) {
            $table->id();
            $table->string('symbol')->unique();
            $table->string('name');
            $table->decimal('value', 15, 2)->nullable();
            $table->decimal('previous_close', 15, 2)->nullable();
            $table->date('data_date')->nullable();
            $table->timestamps();
        });

        Schema::create('watchlist_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('stock_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['user_id', 'stock_id']);
        });

        Schema::create('saved_screens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->json('filters');
            $table->string('sort_by')->nullable();
            $table->string('sort_direction')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('saved_screens');
        Schema::dropIfExists('watchlist_items');
        Schema::dropIfExists('market_indices');
        Schema::dropIfExists('stock_prices');
        Schema::dropIfExists('stocks');
    }
};
