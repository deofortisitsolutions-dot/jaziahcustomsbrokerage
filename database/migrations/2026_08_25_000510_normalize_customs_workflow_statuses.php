<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('customs_entries')
            ->whereIn('current_stage', ['RELEASED', 'PULLED OUT', 'DELIVERED'])
            ->update(['status' => 'RELEASED']);

        DB::table('customs_entries')
            ->where('current_stage', 'CLOSED')
            ->update(['status' => 'CLOSED']);
    }

    public function down(): void
    {
        // Existing operational statuses cannot be reconstructed safely.
    }
};
