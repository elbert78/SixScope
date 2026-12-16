<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Daily prices, fundamentals and the trading calendar load on request now; their runs would not map to a SyncJob case.
     */
    public function up(): void
    {
        DB::table('sync_runs')->whereIn('job', ['calendar:sync', 'prices:sync-daily', 'fundamentals:sync'])->delete();
    }

    public function down(): void {}
};
