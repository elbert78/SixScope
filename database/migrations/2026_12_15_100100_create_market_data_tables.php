<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_quotes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stock_id')->unique()->constrained()->cascadeOnDelete();
            $table->decimal('price', 15, 2);
            $table->decimal('open', 15, 2)->nullable();
            $table->decimal('high', 15, 2)->nullable();
            $table->decimal('low', 15, 2)->nullable();
            $table->unsignedBigInteger('volume')->nullable();
            $table->decimal('value', 22, 0)->nullable();
            $table->decimal('previous_close', 15, 2)->nullable();
            $table->dateTime('as_of');
            $table->timestamps();
        });

        Schema::create('index_prices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('market_index_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->decimal('open', 15, 2)->nullable();
            $table->decimal('high', 15, 2)->nullable();
            $table->decimal('low', 15, 2)->nullable();
            $table->decimal('close', 15, 2);
            $table->unsignedBigInteger('volume')->nullable();
            $table->unique(['market_index_id', 'date']);
        });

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

        Schema::create('corporate_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stock_id')->constrained()->cascadeOnDelete();
            $table->string('type');
            $table->date('date');
            $table->decimal('amount', 18, 6)->nullable();
            $table->string('ratio')->nullable();
            $table->timestamps();
            $table->unique(['stock_id', 'type', 'date']);
            $table->index(['type', 'date']);
        });

        Schema::create('trading_days', function (Blueprint $table) {
            $table->id();
            $table->date('date')->unique();
            $table->boolean('is_trading_day')->default(false);
            $table->string('reason')->nullable();
            $table->timestamps();
        });

        Schema::create('sync_runs', function (Blueprint $table) {
            $table->id();
            $table->string('job');
            $table->dateTime('started_at');
            $table->dateTime('finished_at')->nullable();
            $table->string('status');
            $table->unsignedInteger('rows_changed')->default(0);
            $table->text('error')->nullable();
            $table->timestamps();
            $table->index(['job', 'started_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sync_runs');
        Schema::dropIfExists('trading_days');
        Schema::dropIfExists('corporate_events');
        Schema::dropIfExists('intraday_points');
        Schema::dropIfExists('index_prices');
        Schema::dropIfExists('stock_quotes');
    }
};
