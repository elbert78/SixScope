<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * universe:sync and quotes:sync no longer exist; their runs would not map to a SyncJob case.
     */
    public function up(): void
    {
        DB::table('sync_runs')->whereIn('job', ['universe:sync', 'quotes:sync'])->delete();
    }

    public function down(): void {}
};
