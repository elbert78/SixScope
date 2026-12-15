<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Every reader now uses `stock_ratios`; `market_cap`, `price`, `previous_close`, `data_date` and `as_of` stay on `stocks`.
     */
    public function up(): void
    {
        Schema::table('stocks', function (Blueprint $table) {
            $table->dropColumn(['pe_ratio', 'pb_ratio', 'dividend_yield', 'revenue_growth']);
        });
    }

    public function down(): void
    {
        Schema::table('stocks', function (Blueprint $table) {
            $table->decimal('pe_ratio', 10, 2)->nullable();
            $table->decimal('pb_ratio', 10, 2)->nullable();
            $table->decimal('dividend_yield', 10, 4)->nullable();
            $table->decimal('revenue_growth', 10, 4)->nullable();
        });
    }
};
