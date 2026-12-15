<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stocks', function (Blueprint $table) {
            $table->string('industry')->nullable()->after('sector');
            $table->boolean('is_lq45')->default(false)->after('industry');
            $table->boolean('is_active')->default(true)->after('is_lq45');
            $table->foreignId('added_by')->nullable()->after('is_active')->constrained('users')->nullOnDelete();
            $table->decimal('pb_ratio', 10, 2)->nullable()->after('pe_ratio');
            $table->dateTime('as_of')->nullable()->after('data_date');
            $table->index('is_active');
        });

        Schema::table('stock_prices', function (Blueprint $table) {
            $table->decimal('open', 15, 2)->nullable();
            $table->decimal('high', 15, 2)->nullable();
            $table->decimal('low', 15, 2)->nullable();
            $table->unsignedBigInteger('volume')->nullable();
        });

        Schema::table('market_indices', function (Blueprint $table) {
            $table->dateTime('as_of')->nullable()->after('data_date');
        });
    }

    public function down(): void
    {
        Schema::table('market_indices', function (Blueprint $table) {
            $table->dropColumn('as_of');
        });

        Schema::table('stock_prices', function (Blueprint $table) {
            $table->dropColumn(['open', 'high', 'low', 'volume']);
        });

        Schema::table('stocks', function (Blueprint $table) {
            $table->dropIndex(['is_active']);
            $table->dropConstrainedForeignId('added_by');
            $table->dropColumn(['industry', 'is_lq45', 'is_active', 'pb_ratio', 'as_of']);
        });
    }
};
