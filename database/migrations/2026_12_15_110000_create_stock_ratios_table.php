<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Percentage Ratios are stored as percent values (21.0 means 21%). DER is a plain ratio (0.45 means 0.45x).
     */
    public function up(): void
    {
        Schema::create('stock_ratios', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stock_id')->unique()->constrained()->cascadeOnDelete();
            $table->decimal('price', 15, 2)->nullable();
            $table->decimal('market_cap', 24, 0)->nullable();

            // Valuation
            $table->decimal('pe', 14, 4)->nullable();
            $table->decimal('pbv', 14, 4)->nullable();
            $table->decimal('ps', 14, 4)->nullable();
            $table->decimal('ev_ebitda', 14, 4)->nullable();
            $table->decimal('earnings_yield', 14, 4)->nullable();

            // Per share
            $table->decimal('eps', 18, 4)->nullable();
            $table->decimal('bvps', 18, 4)->nullable();
            $table->decimal('dps', 18, 4)->nullable();

            // Profitability (percent)
            $table->decimal('roe', 14, 4)->nullable();
            $table->decimal('roa', 14, 4)->nullable();
            $table->decimal('gross_margin', 14, 4)->nullable();
            $table->decimal('operating_margin', 14, 4)->nullable();
            $table->decimal('net_margin', 14, 4)->nullable();

            // Growth (percent)
            $table->decimal('revenue_growth', 14, 4)->nullable();
            $table->decimal('earnings_growth', 14, 4)->nullable();
            $table->decimal('net_income_cagr_3y', 14, 4)->nullable();

            // Financial health
            $table->decimal('der', 14, 4)->nullable();
            $table->decimal('current_ratio', 14, 4)->nullable();
            $table->decimal('total_debt', 24, 2)->nullable();
            $table->decimal('total_cash', 24, 2)->nullable();

            // Dividend
            $table->decimal('dividend_yield', 14, 4)->nullable();
            $table->decimal('payout_ratio', 14, 4)->nullable();
            $table->date('last_ex_dividend_date')->nullable();

            // Trading
            $table->decimal('week52_high', 15, 2)->nullable();
            $table->decimal('week52_low', 15, 2)->nullable();
            $table->unsignedBigInteger('avg_volume_3m')->nullable();
            $table->decimal('beta', 10, 4)->nullable();
            $table->decimal('shares_outstanding', 24, 0)->nullable();
            $table->decimal('float_shares', 24, 0)->nullable();

            $table->dateTime('as_of');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_ratios');
    }
};
