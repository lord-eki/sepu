<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE notifications MODIFY status ENUM('pending','sent','delivered','failed','skipped') NOT NULL DEFAULT 'pending'");
    }

    public function down(): void
    {
        DB::table('notifications')->where('status', 'skipped')->update(['status' => 'failed']);

        DB::statement("ALTER TABLE notifications MODIFY status ENUM('pending','sent','delivered','failed') NOT NULL DEFAULT 'pending'");
    }
};
