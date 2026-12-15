<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The visible Screener columns chosen with the column picker (SCR-4). Null means the default columns.
     */
    public function up(): void
    {
        Schema::table('saved_screens', function (Blueprint $table) {
            $table->json('columns')->nullable()->after('filters');
        });
    }

    public function down(): void
    {
        Schema::table('saved_screens', function (Blueprint $table) {
            $table->dropColumn('columns');
        });
    }
};
